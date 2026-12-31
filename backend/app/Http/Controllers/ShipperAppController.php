<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderResource;
use App\Models\AppNotification;
use App\Models\CodSettlement;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryFailure;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Shipper;
use App\Models\ShipperEarning;
use App\Models\ShipperLocation;
use App\Services\DispatchService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShipperAppController extends Controller
{
    private function currentShipper(Request $request): Shipper
    {
        $user = $request->user();
        $shipper = Shipper::with(['user', 'store'])->where('user_id', $user->id)->first();

        if (!$shipper) {
            abort(403, 'Tài khoản chưa được cấp hồ sơ Shipper.');
        }

        if ($shipper->work_status === 'locked') {
            abort(403, 'Tài khoản Shipper của bạn đang bị khóa.');
        }

        return $shipper;
    }

    /**
     * Màn hình chính Shipper: trạng thái làm việc, đơn mời (60s), đơn đang giao, thu nhập hôm nay & COD.
     * GET /api/shipper/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        $shipper = $this->currentShipper($request);

        // Đơn đang mời (còn hạn 60s) hoặc đơn ở trạng thái ready (nếu auto/manual pool)
        $offers = DeliveryAssignment::with(['order.store', 'order.orderDetails.product'])
            ->where('shipper_id', $shipper->id)
            ->where('status', 'offered')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderBy('id', 'desc')
            ->get();

        // Đơn hiện tại đang phụ trách
        $activeOrders = Order::with(['store', 'orderDetails.product', 'deliveryAssignments' => fn($q) => $q->where('shipper_id', $shipper->id)->latest()])
            ->where('shipper_id', $shipper->id)
            ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
            ->orderBy('id', 'desc')
            ->get();

        // Đơn đã phân ngẫu nhiên cho shipper nhưng quán đang pha chế
        $preparingOrders = Order::with(['store', 'orderDetails.product'])
            ->where('shipper_id', $shipper->id)
            ->whereIn('lifecycle_status', ['pending', 'confirmed', 'preparing'])
            ->orderBy('id', 'desc')
            ->get();

        // Pool đơn giao hàng Sẵn sàng của chi nhánh chưa có shipper nhận (để shipper chủ động nhận nhanh)
        $poolOrders = Order::with(['store', 'orderDetails.product'])
            ->where('order_type', 'delivery')
            ->whereNull('shipper_id')
            ->whereIn('lifecycle_status', ['ready', 'waiting_shipper'])
            ->when($shipper->store_id, fn($q) => $q->where('store_id', $shipper->store_id))
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        // Thu nhập & COD hôm nay
        $todayEarning = ShipperEarning::where('shipper_id', $shipper->id)
            ->whereDate('created_at', today())
            ->where('status', 'earned')
            ->sum('total_earning');

        $todayDeliveredCod = Order::where('shipper_id', $shipper->id)
            ->whereDate('delivered_at', today())
            ->whereIn('lifecycle_status', ['delivered', 'completed'])
            ->where('payment_method', 'cod')
            ->sum('total_amount');

        $unreadNotifications = AppNotification::where('user_id', $shipper->user_id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'shipper' => $shipper,
            'offers' => $offers,
            'assigned_preparing_orders' => OrderResource::collection($preparingOrders),
            'pool_orders' => OrderResource::collection($poolOrders),
            'active_orders' => OrderResource::collection($activeOrders),
            'today_earning' => (float) $todayEarning,
            'today_cod_collected' => (float) $todayDeliveredCod,
            'max_concurrent_orders' => (int) Setting::getValue('shipper_max_concurrent_orders', 3),
            'unread_notifications' => $unreadNotifications,
        ]);
    }

    /**
     * Bật / tắt trạng thái làm việc (idle / offline).
     * PATCH /api/shipper/work-status
     */
    public function toggleWorkStatus(Request $request): JsonResponse
    {
        $request->validate(['work_status' => 'required|in:idle,offline']);
        $shipper = $this->currentShipper($request);

        $newStatus = $request->input('work_status');
        if ($newStatus === 'offline') {
            $activeCount = Order::where('shipper_id', $shipper->id)
                ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                ->count();
            if ($activeCount > 0) {
                return response()->json(['message' => 'Bạn vẫn còn đơn đang giao, vui lòng hoàn thành trước khi nghỉ ca.'], 422);
            }
        }

        $shipper->update(['work_status' => $newStatus]);

        return response()->json([
            'message' => $newStatus === 'idle' ? 'Đã bật trạng thái Sẵn sàng nhận đơn.' : 'Đã chuyển sang trạng thái Nghỉ ca.',
            'shipper' => $shipper->fresh(),
        ]);
    }

    /**
     * Cập nhật tọa độ GPS liên tục.
     * POST /api/shipper/location
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $shipper = $this->currentShipper($request);

        $shipper->update([
            'current_lat' => $request->input('latitude'),
            'current_lng' => $request->input('longitude'),
            'last_location_at' => now(),
        ]);

        ShipperLocation::create([
            'shipper_id' => $shipper->id,
            'latitude' => $request->input('latitude'),
            'longitude' => $request->input('longitude'),
            'recorded_at' => now(),
        ]);

        return response()->json(['message' => 'Đã cập nhật vị trí GPS.']);
    }

    /**
     * Shipper nhận đơn (Khóa transaction chống 2 shipper nhận cùng 1 đơn!).
     * POST /api/shipper/assignments/{assignmentId}/accept
     */
    public function acceptAssignment(Request $request, int $assignmentId): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $maxConcurrent = (int) Setting::getValue('shipper_max_concurrent_orders', 3);

        try {
            $order = DB::transaction(function () use ($assignmentId, $shipper, $maxConcurrent) {
                $assignment = DeliveryAssignment::lockForUpdate()->findOrFail($assignmentId);

                if ($assignment->shipper_id !== $shipper->id) {
                    throw new \RuntimeException('Đơn mời này không thuộc về bạn.');
                }

                if ($assignment->status !== 'offered') {
                    throw new \RuntimeException('Lời mời nhận đơn đã hết hạn hoặc không còn khả dụng.');
                }

                if ($assignment->expires_at && now()->gt($assignment->expires_at)) {
                    $assignment->update(['status' => 'expired', 'responded_at' => now()]);
                    throw new \RuntimeException('Đã quá thời gian 60 giây nhận đơn.');
                }

                $lockedOrder = Order::lockForUpdate()->findOrFail($assignment->order_id);

                if ($lockedOrder->shipper_id && $lockedOrder->shipper_id !== $shipper->id) {
                    throw new \RuntimeException('Rất tiếc, đơn này đã có shipper khác nhận trước.');
                }

                if (!in_array($lockedOrder->lifecycle_status, ['ready', 'waiting_shipper'], true)) {
                    throw new \RuntimeException('Đơn hàng không còn ở trạng thái sẵn sàng giao.');
                }

                $activeCount = Order::where('shipper_id', $shipper->id)
                    ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                    ->count();
                if ($activeCount >= $maxConcurrent) {
                    throw new \RuntimeException("Bạn đang giữ tối đa {$maxConcurrent} đơn cùng lúc.");
                }

                $assignment->update(['status' => 'accepted', 'responded_at' => now()]);
                $lockedOrder->update([
                    'shipper_id' => $shipper->id,
                    'lifecycle_status' => 'waiting_shipper',
                    'status' => 2,
                ]);
                $shipper->update(['work_status' => 'busy', 'consecutive_rejects' => 0]);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by' => $shipper->user_id,
                    'from_status' => 'waiting_shipper',
                    'to_status' => 'waiting_shipper',
                    'note' => "Shipper {$shipper->user?->name} đã xác nhận nhận đơn",
                    'created_at' => now(),
                ]);

                return $lockedOrder->load(['store', 'orderDetails.product']);
            });

            return response()->json([
                'message' => "Đã nhận đơn {$order->order_code} thành công!",
                'data' => new OrderResource($order),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Shipper từ chối đơn (tự chuyển cho shipper kế tiếp + cảnh báo nếu từ chối liên tiếp >= 3).
     * POST /api/shipper/assignments/{assignmentId}/reject
     */
    public function rejectAssignment(Request $request, int $assignmentId): JsonResponse
    {
        $request->validate(['reason' => 'nullable|string|max:255']);
        $shipper = $this->currentShipper($request);

        $assignment = DeliveryAssignment::findOrFail($assignmentId);
        if ($assignment->shipper_id !== $shipper->id || $assignment->status !== 'offered') {
            return response()->json(['message' => 'Không thể từ chối lời mời này.'], 422);
        }

        $assignment->update([
            'status' => 'rejected',
            'reject_reason' => $request->input('reason', 'Shipper bận'),
            'responded_at' => now(),
        ]);

        $shipper->increment('consecutive_rejects');
        $warning = null;
        if ($shipper->consecutive_rejects >= 3) {
            $warning = 'Cảnh báo: Bạn đã từ chối 3 đơn liên tiếp! Điều này có thể ảnh hưởng điểm đánh giá.';
            DispatchService::notifyAdmins(
                "Shipper {$shipper->user?->name} từ chối nhiều đơn",
                "Đã từ chối {$shipper->consecutive_rejects} đơn liên tiếp.",
                ['shipper_id' => $shipper->id]
            );
        }

        $order = Order::find($assignment->order_id);
        if ($order && !$order->shipper_id) {
            DispatchService::dispatchAuto($order);
        }

        return response()->json([
            'message' => 'Đã từ chối đơn. Hệ thống đang chuyển cho shipper khác.',
            'warning' => $warning,
        ]);
    }

    /**
     * Cập nhật quy trình giao hàng chuẩn: picked_up -> delivering -> delivered.
     * PATCH /api/shipper/orders/{orderId}/progress
     */
    public function updateDeliveryProgress(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'step' => 'required|in:picked_up,delivering,delivered',
            'cod_collected' => 'nullable|boolean',
            'delivery_otp' => 'nullable|string|max:10',
            'proof_image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $shipper = $this->currentShipper($request);
        $step = $request->input('step');

        try {
            $order = DB::transaction(function () use ($request, $orderId, $shipper, $step) {
                $lockedOrder = Order::lockForUpdate()->findOrFail($orderId);

                if ($lockedOrder->shipper_id !== $shipper->id) {
                    throw new \RuntimeException('Đơn hàng này không thuộc về bạn.');
                }

                $assignment = DeliveryAssignment::where('order_id', $lockedOrder->id)
                    ->where('shipper_id', $shipper->id)
                    ->latest()
                    ->first();

                $prevLifecycle = $lockedOrder->lifecycle_status;

                if ($step === 'picked_up') {
                    if ($prevLifecycle !== 'waiting_shipper') {
                        throw new \RuntimeException('Đơn hàng phải ở trạng thái Chờ lấy hàng.');
                    }
                    if ($assignment) $assignment->update(['status' => 'picked_up']);
                    $lockedOrder->update(['lifecycle_status' => 'delivering', 'status' => 2]);
                    OrderStatusHistory::create([
                        'order_id' => $lockedOrder->id,
                        'changed_by' => $shipper->user_id,
                        'from_status' => $prevLifecycle,
                        'to_status' => 'delivering',
                        'note' => 'Shipper đã xác nhận lấy đủ món tại quán & bắt đầu đi giao',
                        'created_at' => now(),
                    ]);
                } elseif ($step === 'delivering') {
                    if (!in_array($prevLifecycle, ['waiting_shipper', 'delivering'], true)) {
                        throw new \RuntimeException('Không thể chuyển sang Đang giao từ trạng thái hiện tại.');
                    }
                    if ($assignment) $assignment->update(['status' => 'delivering']);
                    $lockedOrder->update(['lifecycle_status' => 'delivering', 'status' => 2]);
                } elseif ($step === 'delivered') {
                    if ($prevLifecycle !== 'delivering') {
                        throw new \RuntimeException('Phải xác nhận lấy hàng & đang giao trước khi hoàn tất giao.');
                    }

                    $proofPath = null;
                    if ($request->hasFile('proof_image')) {
                        $proofPath = $request->file('proof_image')->store('delivery_proofs', 'public');
                    }

                    if ($assignment) {
                        $assignment->update([
                            'status' => 'completed',
                            'proof_image' => $proofPath ?? $assignment->proof_image,
                        ]);
                    }

                    $paymentStatus = $lockedOrder->payment_method === 'cod'
                        ? ($request->boolean('cod_collected', true) ? 'paid' : $lockedOrder->payment_status)
                        : $lockedOrder->payment_status;

                    $lockedOrder->update([
                        'lifecycle_status' => 'delivered',
                        'status' => 3,
                        'payment_status' => $paymentStatus,
                        'delivered_at' => now(),
                    ]);

                    OrderStatusHistory::create([
                        'order_id' => $lockedOrder->id,
                        'changed_by' => $shipper->user_id,
                        'from_status' => 'delivering',
                        'to_status' => 'delivered',
                        'note' => 'Shipper đã giao hàng thành công' . ($lockedOrder->payment_method === 'cod' ? ' & thu đủ COD' : ''),
                        'created_at' => now(),
                    ]);

                    // Ghi nhận thu nhập shipper (idempotent)
                    $calc = PricingService::calculateShipperEarning((float) $lockedOrder->delivery_distance_km, (float) $shipper->base_commission);
                    ShipperEarning::firstOrCreate(
                        ['order_id' => $lockedOrder->id],
                        [
                            'shipper_id' => $shipper->id,
                            'base_fee' => $calc['base_fee'],
                            'distance_bonus' => $calc['distance_bonus'],
                            'peak_bonus' => $calc['peak_bonus'],
                            'total_earning' => $lockedOrder->shipper_earning > 0 ? $lockedOrder->shipper_earning : $calc['total_earning'],
                            'status' => 'earned',
                        ]
                    );

                    // Cập nhật bảng đối soát COD ngày hôm nay nếu là đơn COD
                    if ($lockedOrder->payment_method === 'cod') {
                        $settlement = CodSettlement::firstOrCreate(
                            ['shipper_id' => $shipper->id, 'settlement_date' => today()],
                            ['store_id' => $shipper->store_id, 'total_cod_collected' => 0, 'total_settled' => 0, 'balance_due' => 0, 'status' => 'pending']
                        );
                        $newCollected = (float) $settlement->total_cod_collected + (float) $lockedOrder->total_amount;
                        $settlement->update([
                            'total_cod_collected' => $newCollected,
                            'balance_due' => max(0, $newCollected - (float) $settlement->total_settled),
                            'status' => 'pending',
                        ]);
                    }

                    $shipper->increment('total_deliveries');
                    $remaining = Order::where('shipper_id', $shipper->id)
                        ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                        ->where('id', '!=', $lockedOrder->id)
                        ->count();
                    if ($remaining === 0) {
                        $shipper->update(['work_status' => 'idle']);
                    }
                }

                return $lockedOrder->fresh(['store', 'orderDetails.product']);
            });

            return response()->json([
                'message' => 'Cập nhật tiến trình giao hàng thành công!',
                'data' => new OrderResource($order),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Báo cáo giao thất bại (đơn quay về Admin xử lý).
     * POST /api/shipper/orders/{orderId}/fail
     */
    public function reportFailure(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'reason_code' => 'required|in:unreachable,customer_refused,wrong_address,other',
            'note' => 'nullable|string|max:500',
            'evidence_image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $shipper = $this->currentShipper($request);

        return DB::transaction(function () use ($request, $orderId, $shipper) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            if ($order->shipper_id !== $shipper->id) {
                return response()->json(['message' => 'Đơn hàng này không thuộc về bạn.'], 422);
            }

            $img = null;
            if ($request->hasFile('evidence_image')) {
                $img = $request->file('evidence_image')->store('delivery_failures', 'public');
            }

            $failure = DeliveryFailure::create([
                'order_id' => $order->id,
                'shipper_id' => $shipper->id,
                'reason_code' => $request->input('reason_code'),
                'note' => $request->input('note'),
                'evidence_image' => $img,
            ]);

            DeliveryAssignment::where('order_id', $order->id)
                ->where('shipper_id', $shipper->id)
                ->whereIn('status', ['accepted', 'picked_up', 'delivering'])
                ->update(['status' => 'failed', 'reject_reason' => $request->input('reason_code')]);

            $prev = $order->lifecycle_status;
            $order->update(['lifecycle_status' => 'failed', 'status' => 4]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by' => $shipper->user_id,
                'from_status' => $prev,
                'to_status' => 'failed',
                'note' => "Giao thất bại ({$request->input('reason_code')}): " . ($request->input('note') ?? ''),
                'created_at' => now(),
            ]);

            $remaining = Order::where('shipper_id', $shipper->id)
                ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                ->count();
            if ($remaining === 0) {
                $shipper->update(['work_status' => 'idle']);
            }

            DispatchService::notifyAdmins(
                "Đơn {$order->order_code} giao thất bại",
                "Lý do: {$request->input('reason_code')} - " . ($request->input('note') ?? ''),
                ['order_id' => $order->id]
            );

            return response()->json([
                'message' => 'Đã gửi báo cáo giao thất bại về Admin.',
                'data' => $failure,
            ]);
        });
    }

    /**
     * Danh sách đơn của tôi (lọc theo trạng thái).
     * GET /api/shipper/orders
     */
    public function myDeliveries(Request $request): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $perPage = max(1, min((int) $request->input('per_page', 10), 50));

        $query = Order::with(['store', 'orderDetails.product'])
            ->where('shipper_id', $shipper->id)
            ->orderBy('id', 'desc');

        if ($request->filled('group')) {
            if ($request->input('group') === 'active') {
                $query->whereIn('lifecycle_status', ['waiting_shipper', 'delivering']);
            } elseif ($request->input('group') === 'done') {
                $query->whereIn('lifecycle_status', ['delivered', 'completed']);
            } elseif ($request->input('group') === 'failed') {
                $query->whereIn('lifecycle_status', ['cancelled', 'failed']);
            }
        }

        $orders = $query->paginate($perPage);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Thu nhập Shipper (ngày / tuần / tháng + chi tiết từng đơn).
     * GET /api/shipper/earnings
     */
    public function earnings(Request $request): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $perPage = max(1, min((int) $request->input('per_page', 10), 50));

        $items = ShipperEarning::with('order')
            ->where('shipper_id', $shipper->id)
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'summary' => [
                'today' => (float) ShipperEarning::where('shipper_id', $shipper->id)->whereDate('created_at', today())->sum('total_earning'),
                'week' => (float) ShipperEarning::where('shipper_id', $shipper->id)->where('created_at', '>=', now()->startOfWeek())->sum('total_earning'),
                'month' => (float) ShipperEarning::where('shipper_id', $shipper->id)->whereMonth('created_at', now()->month)->sum('total_earning'),
                'total_orders' => $shipper->total_deliveries,
            ],
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ]);
    }

    /**
     * Đối soát COD của Shipper.
     * GET /api/shipper/cod
     */
    public function codHistory(Request $request): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $rows = CodSettlement::with(['store', 'confirmer'])
            ->where('shipper_id', $shipper->id)
            ->orderBy('settlement_date', 'desc')
            ->paginate(10);

        return response()->json([
            'summary' => [
                'total_collected' => (float) CodSettlement::where('shipper_id', $shipper->id)->sum('total_cod_collected'),
                'total_settled' => (float) CodSettlement::where('shipper_id', $shipper->id)->sum('total_settled'),
                'total_balance_due' => (float) CodSettlement::where('shipper_id', $shipper->id)->sum('balance_due'),
            ],
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function reviews(Request $request): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $reviews = Review::with(['user', 'product', 'order'])
            ->where('shipper_id', $shipper->id)
            ->orderBy('id', 'desc')
            ->paginate(10);

        return response()->json([
            'rating_avg' => $shipper->rating_avg,
            'data' => $reviews->items(),
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $notifs = AppNotification::where('user_id', $shipper->user_id)
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        if ($request->boolean('mark_read')) {
            AppNotification::where('user_id', $shipper->user_id)->where('is_read', false)->update(['is_read' => true]);
        }

        return response()->json(['data' => $notifs]);
    }

    /**
     * Shipper chủ động nhận đơn từ Pool đơn sẵn sàng của chi nhánh (có lock transaction chống trùng).
     * POST /api/shipper/orders/{orderId}/claim
     */
    public function claimPoolOrder(Request $request, int $orderId): JsonResponse
    {
        $shipper = $this->currentShipper($request);
        $maxConcurrent = (int) Setting::getValue('shipper_max_concurrent_orders', 3);

        try {
            $order = DB::transaction(function () use ($orderId, $shipper, $maxConcurrent) {
                $lockedOrder = Order::lockForUpdate()->findOrFail($orderId);

                if ($lockedOrder->order_type !== 'delivery') {
                    throw new \RuntimeException('Chỉ nhận được đơn giao hàng.');
                }
                if ($lockedOrder->shipper_id && $lockedOrder->shipper_id !== $shipper->id) {
                    throw new \RuntimeException('Đơn này vừa có shipper khác nhận trước.');
                }
                if (!in_array($lockedOrder->lifecycle_status, ['ready', 'waiting_shipper'], true)) {
                    throw new \RuntimeException('Đơn hàng không còn ở trạng thái sẵn sàng giao.');
                }

                $activeCount = Order::where('shipper_id', $shipper->id)
                    ->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])
                    ->count();
                if ($activeCount >= $maxConcurrent) {
                    throw new \RuntimeException("Bạn đang giữ tối đa {$maxConcurrent} đơn cùng lúc.");
                }

                DeliveryAssignment::where('order_id', $lockedOrder->id)
                    ->where('status', 'offered')
                    ->update(['status' => 'reassigned', 'responded_at' => now()]);

                DeliveryAssignment::create([
                    'order_id' => $lockedOrder->id,
                    'shipper_id' => $shipper->id,
                    'assign_type' => 'auto',
                    'status' => 'accepted',
                    'offered_at' => now(),
                    'responded_at' => now(),
                    'delivery_otp' => (string) random_int(1000, 9999),
                ]);

                $prev = $lockedOrder->lifecycle_status;
                $lockedOrder->update([
                    'shipper_id' => $shipper->id,
                    'lifecycle_status' => 'waiting_shipper',
                    'status' => 2,
                ]);
                $shipper->update(['work_status' => 'busy', 'consecutive_rejects' => 0]);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by' => $shipper->user_id,
                    'from_status' => $prev,
                    'to_status' => 'waiting_shipper',
                    'note' => "Shipper {$shipper->user?->name} đã chủ động nhận đơn từ Pool chi nhánh",
                    'created_at' => now(),
                ]);

                return $lockedOrder->load(['store', 'orderDetails.product']);
            });

            return response()->json([
                'message' => "Đã nhận đơn {$order->order_code} thành công!",
                'data' => new OrderResource($order),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
