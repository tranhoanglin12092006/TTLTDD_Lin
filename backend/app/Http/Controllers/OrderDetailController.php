<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderDetailRequest;
use App\Http\Resources\OrderDetailResource;
use App\Models\OrderDetail;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class OrderDetailController extends Controller
{
    /**
     * Lấy danh sách chi tiết đơn hàng.
     * GET /api/order-details
     */
    public function index()
    {
        $orderDetails = OrderDetail::with('product')->orderBy('id', 'desc')->get();

        return OrderDetailResource::collection($orderDetails);
    }

    /**
     * Thêm sản phẩm vào chi tiết đơn hàng.
     * POST /api/order-details
     */
    public function store(OrderDetailRequest $request): JsonResponse|OrderDetailResource
    {
        try {
            $data = $request->validated();

            $orderDetail = OrderDetail::where('order_id', $data['order_id'])
                ->where('product_id', $data['product_id'])
                ->first();

            if ($orderDetail) {
                $orderDetail->quantity += $data['quantity'];
                $orderDetail->save();
            } else {
                $orderDetail = OrderDetail::create($data);
            }

            $orderDetail->load('product');

            return new OrderDetailResource($orderDetail);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thêm chi tiết đơn hàng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xem một chi tiết đơn hàng.
     * GET /api/order-details/{id}
     */
    public function show($id): OrderDetailResource
    {
        $orderDetail = OrderDetail::with('product')->findOrFail($id);

        return new OrderDetailResource($orderDetail);
    }

    /**
     * Cập nhật số lượng sản phẩm trong chi tiết đơn hàng.
     * PUT /api/order-details/{id}
     */
    public function update(OrderDetailRequest $request, $id): JsonResponse|OrderDetailResource
    {
        try {
            $orderDetail = OrderDetail::findOrFail($id);
            $data = $request->validated();
            $orderDetail->load('product');

            if (!$orderDetail->product) {
                return response()->json([
                    'message' => 'Sản phẩm liên kết không tồn tại.',
                ], 404);
            }

            $product = $orderDetail->product;
            $unitPrice = ($product->sale_price !== null && $product->sale_price > 0 && $product->sale_price < $product->price)
                ? $product->sale_price
                : $product->price;

            $orderDetail->update([
                'quantity' => $data['quantity'],
                'price' => $unitPrice,
            ]);

            return new OrderDetailResource($orderDetail);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật chi tiết đơn hàng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa một chi tiết đơn hàng.
     * DELETE /api/order-details/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $orderDetail = OrderDetail::findOrFail($id);
            $orderDetail->delete();

            return response()->json([
                'message' => 'Xóa chi tiết đơn hàng thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa chi tiết đơn hàng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
