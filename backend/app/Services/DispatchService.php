<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\Shipper;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DispatchService
{
    /**
     * Gán đơn thủ công cho 1 shipper cụ thể (khi đơn đang ready hoặc waiting_shipper).
     */
    public static function assignManual(Order $order, Shipper $shipper, int $adminId): DeliveryAssignment
    {
        return DB::transaction(function () use ($order, $shipper, $adminId) {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);

            if (!in_array($lockedOrder->lifecycle_status, ['ready', 'waiting_shipper'], true)) {
                throw new \RuntimeException('Chỉ có thể gán shipper khi đơn ở trạng thái Sẵn sàng hoặc Chờ shipper nhận.');
            }

            if ($lockedOrder->order_type !== 'delivery') {
                throw new \RuntimeException('Đơn nhận tại quầy (Pickup) không cần điều phối shipper.');
            }

            if (!in_array($shipper->work_status, ['idle', 'busy'], true)) {
                throw new \RuntimeException('Shipper đang nghỉ hoặc bị khóa, không thể nhận đơn.');
            }

            $maxConcurrent = (int) Setting::getValue('shipper_max_concurrent_orders', 3);
            $activeCount = Order::where('shipper_id', $shipper->id)
                ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                ->count();
            if ($activeCount >= $maxConcurrent) {
                throw new \RuntimeException("Shipper đã đạt giới hạn {$maxConcurrent} đơn đang giao.");
            }

            // Hủy các offer cũ đang treo của đơn này
            DeliveryAssignment::where('order_id', $lockedOrder->id)
                ->where('status', 'offered')
                ->update(['status' => 'reassigned', 'responded_at' => now()]);

            $assignment = DeliveryAssignment::create([
                'order_id' => $lockedOrder->id,
                'shipper_id' => $shipper->id,
                'assigned_by' => $adminId,
                'assign_type' => 'manual',
                'status' => 'accepted',
                'offered_at' => now(),
                'responded_at' => now(),
                'delivery_otp' => (string) random_int(1000, 9999),
            ]);

            $prevStatus = $lockedOrder->lifecycle_status;
            $lockedOrder->update([
                'shipper_id' => $shipper->id,
                'lifecycle_status' => 'waiting_shipper',
                'status' => 2, // Tương thích bảng cũ
            ]);

            $shipper->update(['work_status' => 'busy']);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by' => $adminId,
                'from_status' => $prevStatus,
                'to_status' => 'waiting_shipper',
                'note' => "Admin gán thủ công cho shipper {$shipper->user?->name}",
                'created_at' => now(),
            ]);

            AppNotification::create([
                'user_id' => $shipper->user_id,
                'title' => "Đơn giao mới {$lockedOrder->order_code}",
                'body' => "Bạn được gán đơn giao tới {$lockedOrder->address}. Thu nhập: " . number_format($lockedOrder->shipper_earning, 0, ',', '.') . 'đ.',
                'type' => 'dispatch',
                'data' => ['order_id' => $lockedOrder->id, 'assignment_id' => $assignment->id],
            ]);

            AuditLogService::record('dispatch.manual', 'Order', $lockedOrder->id, null, [
                'shipper_id' => $shipper->id,
            ], $adminId);

            return $assignment->load('shipper.user');
        });
    }

    /**
     * Phát đơn tự động cho shipper rảnh gần nhất (thời hạn nhận 60 giây).
     */
    public static function dispatchAuto(Order $order, ?int $actorId = null): ?DeliveryAssignment
    {
        return DB::transaction(function () use ($order, $actorId) {
            $lockedOrder = Order::with('store')->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->order_type !== 'delivery' || $lockedOrder->shipper_id) {
                return null;
            }

            if (!in_array($lockedOrder->lifecycle_status, ['ready', 'waiting_shipper'], true)) {
                return null;
            }

            // Đánh dấu hết hạn các offer quá 60s; nếu Admin chủ động bấm phát lại ($actorId !== null), đóng offer đang treo cũ
            DeliveryAssignment::where('order_id', $lockedOrder->id)
                ->where('status', 'offered')
                ->when($actorId === null, fn($q) => $q->where('expires_at', '<', now()))
                ->update(['status' => 'expired', 'responded_at' => now()]);

            // Không phát lại cho shipper đã từ chối hoặc để quá hạn đơn này
            $excludedIds = DeliveryAssignment::where('order_id', $lockedOrder->id)
                ->whereIn('status', ['rejected', 'expired', 'reassigned'])
                ->pluck('shipper_id')
                ->toArray();

            $maxConcurrent = (int) Setting::getValue('shipper_max_concurrent_orders', 3);
            $timeoutSeconds = (int) Setting::getValue('dispatch_offer_timeout_seconds', 60);

            $filterCandidates = function (?int $storeId, array $exclude) use ($maxConcurrent) {
                return Shipper::with('user')
                    ->whereIn('work_status', ['idle', 'busy'])
                    ->when($storeId, fn($q) => $q->where('store_id', $storeId))
                    ->whereNotIn('id', $exclude)
                    ->get()
                    ->filter(function ($s) use ($maxConcurrent) {
                        if (!$s->user || !$s->user->status) return false;
                        $activeCount = Order::where('shipper_id', $s->id)
                            ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                            ->count();
                        return $activeCount < $maxConcurrent;
                    });
            };

            // Bước 1: Tìm shipper khả dụng trong cùng chi nhánh
            $candidates = $filterCandidates($lockedOrder->store_id, $excludedIds);

            // Bước 2: Nếu chi nhánh hết shipper khả dụng, mở rộng sang chi nhánh lân cận toàn hệ thống
            if ($candidates->isEmpty()) {
                $candidates = $filterCandidates(null, $excludedIds);
            }

            // Bước 3: Nếu Admin chủ động bấm Phát tự động lại nhưng tất cả shipper đều đã từng expired/reassigned, bỏ qua expired để xoay vòng mới
            if ($candidates->isEmpty() && $actorId !== null) {
                $rejectedOnly = DeliveryAssignment::where('order_id', $lockedOrder->id)
                    ->where('status', 'rejected')
                    ->pluck('shipper_id')
                    ->toArray();
                $candidates = $filterCandidates($lockedOrder->store_id, $rejectedOnly);
                if ($candidates->isEmpty()) {
                    $candidates = $filterCandidates(null, $rejectedOnly);
                }
            }

            if ($candidates->isEmpty()) {
                // Báo Admin vì không có shipper rảnh nhận đơn
                self::notifyAdmins(
                    "Cảnh báo điều phối đơn {$lockedOrder->order_code}",
                    'Không tìm thấy shipper rảnh phù hợp hoặc tất cả đã từ chối. Vui lòng gán thủ công.',
                    ['order_id' => $lockedOrder->id]
                );
                return null;
            }

            $storeLat = $lockedOrder->store?->latitude ?? $lockedOrder->customer_lat;
            $storeLng = $lockedOrder->store?->longitude ?? $lockedOrder->customer_lng;

            $nearest = $candidates->sortBy(function ($s) use ($storeLat, $storeLng) {
                $statusWeight = $s->work_status === 'idle' ? 0 : 100;
                $dist = PricingService::calculateDistanceKm($storeLat, $storeLng, $s->current_lat, $s->current_lng);
                return $statusWeight + $dist;
            })->first();

            $assignment = DeliveryAssignment::create([
                'order_id' => $lockedOrder->id,
                'shipper_id' => $nearest->id,
                'assigned_by' => $actorId,
                'assign_type' => 'auto',
                'status' => 'offered',
                'offered_at' => now(),
                'expires_at' => now()->addSeconds($timeoutSeconds),
                'delivery_otp' => (string) random_int(1000, 9999),
            ]);

            if ($lockedOrder->lifecycle_status === 'ready') {
                $lockedOrder->update(['lifecycle_status' => 'waiting_shipper']);
                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by' => $actorId,
                    'from_status' => 'ready',
                    'to_status' => 'waiting_shipper',
                    'note' => "Hệ thống tự động phát đơn tới {$nearest->user?->name} ({$timeoutSeconds}s)",
                    'created_at' => now(),
                ]);
            }

            AppNotification::create([
                'user_id' => $nearest->user_id,
                'title' => "Có đơn mới {$lockedOrder->order_code}!",
                'body' => "Nhận đơn trong {$timeoutSeconds}s • Giao tới {$lockedOrder->address}",
                'type' => 'dispatch',
                'data' => ['order_id' => $lockedOrder->id, 'assignment_id' => $assignment->id],
            ]);

            return $assignment->load('shipper.user');
        });
    }

    /**
     * Đổi shipper giữa chừng (ghi lý do & thông báo cả 2 shipper).
     */
    public static function reassign(Order $order, Shipper $newShipper, string $reason, int $adminId): DeliveryAssignment
    {
        return DB::transaction(function () use ($order, $newShipper, $reason, $adminId) {
            $lockedOrder = Order::lockForUpdate()->findOrFail($order->id);
            $oldShipperId = $lockedOrder->shipper_id;

            if ($oldShipperId === $newShipper->id) {
                throw new \RuntimeException('Shipper mới phải khác shipper hiện tại.');
            }

            DeliveryAssignment::where('order_id', $lockedOrder->id)
                ->whereIn('status', ['offered', 'accepted', 'picked_up', 'delivering'])
                ->update([
                    'status' => 'reassigned',
                    'reject_reason' => $reason,
                    'responded_at' => now(),
                ]);

            if ($oldShipperId) {
                $oldShipper = Shipper::find($oldShipperId);
                if ($oldShipper) {
                    AppNotification::create([
                        'user_id' => $oldShipper->user_id,
                        'title' => "Đã thu hồi đơn {$lockedOrder->order_code}",
                        'body' => "Lý do: {$reason}",
                        'type' => 'dispatch',
                        'data' => ['order_id' => $lockedOrder->id],
                    ]);
                    $remaining = Order::where('shipper_id', $oldShipper->id)
                        ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                        ->where('id', '!=', $lockedOrder->id)
                        ->count();
                    if ($remaining === 0 && $oldShipper->work_status === 'busy') {
                        $oldShipper->update(['work_status' => 'idle']);
                    }
                }
            }

            $lockedOrder->update([
                'shipper_id' => null,
                'lifecycle_status' => 'waiting_shipper',
            ]);

            $assignment = self::assignManual($lockedOrder, $newShipper, $adminId);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by' => $adminId,
                'from_status' => $lockedOrder->lifecycle_status,
                'to_status' => 'waiting_shipper',
                'note' => "Đổi shipper giữa chừng. Lý do: {$reason}",
                'created_at' => now(),
            ]);

            return $assignment;
        });
    }

    public static function notifyAdmins(string $title, string $body, array $data = []): void
    {
        $adminIds = User::whereIn('role', ['admin', 'branch_manager'])->pluck('id');
        foreach ($adminIds as $uid) {
            AppNotification::create([
                'user_id' => $uid,
                'title' => $title,
                'body' => $body,
                'type' => 'alert',
                'data' => $data,
            ]);
        }
    }
}
