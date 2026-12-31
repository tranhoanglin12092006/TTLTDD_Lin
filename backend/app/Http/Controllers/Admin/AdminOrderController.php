<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\OrderController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return app(OrderController::class)->index($request);
    }

    public function show($id): JsonResponse
    {
        return app(OrderController::class)->show($id);
    }

    public function transitionLifecycle(Request $request, $id): JsonResponse
    {
        return app(OrderController::class)->transitionLifecycle($request, $id);
    }

    public function assignShipper(Request $request, int $orderId): JsonResponse
    {
        return app(DeliveryController::class)->assign($request, $orderId);
    }

    public function confirmPayment(int $id): JsonResponse
    {
        $order = \App\Models\Order::findOrFail($id);
        $order->update(['payment_status' => 'paid']);

        \App\Models\PaymentTransaction::where('order_id', $order->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

        return response()->json([
            'message' => 'Đã xác nhận thanh toán cho đơn ' . $order->order_code,
            'data' => new \App\Http\Resources\OrderResource($order->fresh()),
        ]);
    }
}
