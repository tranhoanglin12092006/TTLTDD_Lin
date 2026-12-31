<?php

namespace App\Http\Controllers;

use App\Models\BranchProductStock;
use App\Models\BranchToppingStock;
use App\Models\Product;
use App\Models\ProductSize;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductBranchController extends Controller
{
    /**
     * Cập nhật cấu hình Size S/M/L & nhóm Topping cho phép của 1 sản phẩm.
     * PUT /api/products/{id}/options
     */
    public function updateOptions(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'sizes' => 'nullable|array',
            'sizes.*.size_code' => 'required|in:S,M,L',
            'sizes.*.price' => 'required|numeric|min:0',
            'topping_ids' => 'nullable|array',
            'topping_ids.*' => 'exists:toppings,id',
            'max_toppings' => 'nullable|integer|min:0|max:10',
        ]);

        if ($request->has('sizes')) {
            ProductSize::where('product_id', $product->id)->delete();
            foreach ($request->input('sizes', []) as $sz) {
                ProductSize::create([
                    'product_id' => $product->id,
                    'size_code' => $sz['size_code'],
                    'price' => $sz['price'],
                    'is_default' => ($sz['size_code'] === 'M'),
                ]);
            }
        }

        if ($request->has('topping_ids')) {
            $product->allowedToppings()->sync($request->input('topping_ids', []));
        }

        if ($request->filled('max_toppings')) {
            $product->update(['max_toppings' => (int) $request->input('max_toppings')]);
        }

        AuditLogService::record('product.update_options', 'Product', $product->id, null, $request->only(['sizes', 'topping_ids', 'max_toppings']));
        return response()->json([
            'message' => 'Đã cập nhật Size & Topping cho món.',
            'data' => $product->fresh(['sizes', 'allowedToppings']),
        ]);
    }

    /**
     * Bật/tắt còn hàng sản phẩm hoặc topping theo từng chi nhánh.
     * PATCH /api/branches/{storeId}/stock
     */
    public function toggleBranchStock(Request $request, int $storeId): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:product,topping',
            'item_id' => 'required|integer',
            'is_available' => 'required|boolean',
            'stock' => 'nullable|integer|min:0',
        ]);

        if ($request->input('type') === 'product') {
            $row = BranchProductStock::updateOrCreate(
                ['store_id' => $storeId, 'product_id' => $request->input('item_id')],
                [
                    'is_available' => $request->boolean('is_available'),
                    'stock' => $request->input('stock', 100),
                ]
            );
        } else {
            $row = BranchToppingStock::updateOrCreate(
                ['store_id' => $storeId, 'topping_id' => $request->input('item_id')],
                ['is_available' => $request->boolean('is_available')]
            );
        }

        AuditLogService::record('branch_stock.toggle', 'Store', $storeId, null, $request->all());
        return response()->json(['message' => 'Đã cập nhật tồn kho chi nhánh.', 'data' => $row]);
    }

    /**
     * Danh sách tồn kho theo chi nhánh.
     * GET /api/branches/{storeId}/stocks
     */
    public function listBranchStocks(int $storeId): JsonResponse
    {
        return response()->json([
            'products' => BranchProductStock::with('product')->where('store_id', $storeId)->get(),
            'toppings' => BranchToppingStock::with('topping')->where('store_id', $storeId)->get(),
        ]);
    }
}
