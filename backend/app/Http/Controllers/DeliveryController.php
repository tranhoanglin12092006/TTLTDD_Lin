<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderResource;
use App\Models\AppNotification;
use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\Shipper;
use App\Services\AuditLogService;
use App\Services\DispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeliveryController extends Controller
{
    /**
     * Bảng điều phối thời gian thực: đơn sẵn sàng/chờ shipper/đang giao/thất bại + vị trí shipper + cảnh báo trễ.
     * GET /api/dispatch/board
     */
    public function board(Request $request): JsonResponse
    {
        $user = $request->user();
        $storeId = ($user && $user->role === 'branch_manager' && $user->store_id)
            ? $user->store_id
            : $request->input('store_id');

        $lateMinutes = (int) Setting::getValue('late_order_minutes', 25);

        $ordersQuery = Order::with(['store', 'shipper.user', 'orderDetails.product', 'deliveryFailure', 'deliveryAssignments.shipper.user'])
            ->whereIn('lifecycle_status', ['ready', 'waiting_shipper', 'delivering', 'delivered', 'failed'])
            ->where('order_type', 'delivery')
            ->orderBy('id', 'desc');

        if ($storeId) {
            $ordersQuery->where('store_id', $storeId);
        }

        $orders = $ordersQuery->get();

        $lateOrders = $orders->filter(function ($o) use ($lateMinutes) {
            if (in_array($o->lifecycle_status, ['completed', 'cancelled', 'delivered'], true)) {
                return false;
            }
            return $o->created_at && $o->created_at->diffInMinutes(now()) >= $lateMinutes;
        })->values();

        $shippersQuery = Shipper::with(['user', 'store'])
            ->withCount(['orders as active_orders_count' => fn($q) => $q->whereIn('lifecycle_status', ['waiting_shipper', 'delivering'])]);
        if ($storeId) {
            $shippersQuery->where('store_id', $storeId);
        }

        $shippers = $shippersQuery->get();

        return response()->json([
            'orders' => OrderResource::collection($orders),
            'late_orders' => OrderResource::collection($lateOrders),
            'late_threshold_minutes' => $lateMinutes,
            'shippers' => $shippers,
            'dispatch_mode' => Setting::getValue('dispatch_mode', 'manual'),
            'offer_timeout_seconds' => (int) Setting::getValue('dispatch_offer_timeout_seconds', 60),
        ]);
    }

    /**
     * Gán đơn thủ công hoặc tự động cho Shipper.
     * POST /api/dispatch/{orderId}/assign
     */
    public function assign(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'mode' => 'required|in:manual,auto',
            'shipper_id' => 'required_if:mode,manual|nullable|exists:shippers,id',
        ]);

        $order = Order::findOrFail($orderId);
        $adminId = Auth::guard('sanctum')->id() ?? Auth::id() ?? 1;

        try {
            if ($request->input('mode') === 'manual') {
                $shipper = Shipper::with('user')->findOrFail($request->input('shipper_id'));
                $assignment = DispatchService::assignManual($order, $shipper, $adminId);
                return response()->json([
                    'message' => "Đã gán đơn {$order->order_code} cho shipper {$shipper->user?->name}.",
                    'data' => $assignment,
                ]);
            }

            $assignment = DispatchService::dispatchAuto($order, $adminId);
            if (!$assignment) {
                return response()->json([
                    'message' => 'Không tìm thấy shipper rảnh phù hợp. Hệ thống đã ghi cảnh báo cho Admin.',
                ], 422);
            }

            return response()->json([
                'message' => "Đã phát đơn {$order->order_code} tự động tới {$assignment->shipper?->user?->name} (60s nhận).",
                'data' => $assignment,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Đổi shipper giữa chừng (ghi rõ lý do).
     * POST /api/dispatch/{orderId}/reassign
     */
    public function reassign(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'shipper_id' => 'required|exists:shippers,id',
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => 'Bắt buộc nhập lý do đổi shipper.',
        ]);

        $order = Order::findOrFail($orderId);
        $newShipper = Shipper::with('user')->findOrFail($request->input('shipper_id'));
        $adminId = Auth::guard('sanctum')->id() ?? Auth::id() ?? 1;

        try {
            $assignment = DispatchService::reassign($order, $newShipper, $request->input('reason'), $adminId);
            return response()->json([
                'message' => "Đã đổi sang shipper {$newShipper->user?->name}.",
                'data' => $assignment,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Xử lý đơn giao thất bại (giao lại hoặc hủy đơn).
     * POST /api/dispatch/{orderId}/resolve-failure
     */
    public function resolveFailure(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'resolution' => 'required|in:retry,cancel',
            'note' => 'nullable|string|max:500',
        ]);

        $order = Order::with('deliveryFailure')->findOrFail($orderId);
        $adminId = Auth::guard('sanctum')->id() ?? Auth::id() ?? 1;
        $resolution = $request->input('resolution');

        if ($order->deliveryFailure) {
            $order->deliveryFailure->update([
                'resolved_by' => $adminId,
                'resolution' => $resolution . ($request->filled('note') ? ': ' . $request->input('note') : ''),
            ]);
        }

        if ($resolution === 'retry') {
            $order->update([
                'shipper_id' => null,
                'lifecycle_status' => 'ready',
                'status' => 1,
            ]);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by' => $adminId,
                'from_status' => 'failed',
                'to_status' => 'ready',
                'note' => 'Admin mở lại điều phối giao lại: ' . ($request->input('note') ?? ''),
                'created_at' => now(),
            ]);
            return response()->json(['message' => 'Đã đưa đơn quay lại trạng thái Sẵn sàng để điều phối lại.']);
        }

        $order->update([
            'lifecycle_status' => 'cancelled',
            'status' => 4,
            'cancel_reason' => 'Giao thất bại: ' . ($request->input('note') ?? 'Admin xác nhận hủy'),
        ]);
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'changed_by' => $adminId,
            'from_status' => 'failed',
            'to_status' => 'cancelled',
            'note' => $order->cancel_reason,
            'created_at' => now(),
        ]);

        AuditLogService::record('dispatch.resolve_failure', 'Order', $order->id, null, ['resolution' => $resolution], $adminId);
        return response()->json(['message' => 'Đã đóng và hủy đơn giao thất bại.']);
    }

    /**
     * Quét vòng lặp: chuyển tiếp offer hết hạn 60s & hủy đơn thanh toán online quá 15 phút.
     * POST /api/dispatch/tick
     */
    public function tick(): JsonResponse
    {
        $rotated = 0;
        $expiredOffers = DeliveryAssignment::where('status', 'offered')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expiredOffers as $offer) {
            $offer->update(['status' => 'expired', 'responded_at' => now()]);
            $order = Order::find($offer->order_id);
            if ($order && !$order->shipper_id && $order->lifecycle_status === 'waiting_shipper') {
                DispatchService::dispatchAuto($order);
                $rotated++;
            }
        }

        // Hủy đơn chưa thanh toán online quá 15 phút
        $cancelledOnline = 0;
        $onlineTimeout = (int) Setting::getValue('online_payment_timeout_minutes', 15);
        $expiredOrders = Order::where('payment_status', 'unpaid')
            ->whereNotIn('payment_method', ['cod', 'cash'])
            ->whereIn('lifecycle_status', ['pending', 'confirmed'])
            ->where('created_at', '<', now()->subMinutes($onlineTimeout))
            ->get();

        foreach ($expiredOrders as $ord) {
            $prev = $ord->lifecycle_status;
            $ord->update([
                'lifecycle_status' => 'cancelled',
                'status' => 4,
                'cancel_reason' => "Quá {$onlineTimeout} phút chưa hoàn tất thanh toán trực tuyến.",
            ]);
            OrderStatusHistory::create([
                'order_id' => $ord->id,
                'changed_by' => null,
                'from_status' => $prev,
                'to_status' => 'cancelled',
                'note' => $ord->cancel_reason,
                'created_at' => now(),
            ]);
            $cancelledOnline++;
        }

        return response()->json([
            'rotated_offers' => $rotated,
            'cancelled_unpaid_online' => $cancelledOnline,
        ]);
    }
}
