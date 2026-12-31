<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * Hiển thị danh sách sản phẩm có phân trang, tìm kiếm, lọc theo danh mục / thương hiệu.
     * GET /api/products
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        if ($request->boolean('trashed') || $request->input('status') === 'trash') {
            $query = Product::onlyTrashed()->with(['category', 'brand', 'sizes', 'allowedToppings'])->orderBy('deleted_at', 'desc');
        } elseif ($request->boolean('active_only')) {
            // App khách hàng tải danh sách menu nhẹ, nhanh hơn
            $query = Product::with(['category', 'brand'])->orderBy('id', 'desc');
        } else {
            $query = Product::with(['category', 'brand', 'sizes', 'allowedToppings'])->orderBy('id', 'desc');

            if ($request->boolean('active_only')) {
                $query->where('status', true);
            }

            if ($request->boolean('best_seller_only')) {
                $query->where('is_best_seller', true);
            }
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->input('brand_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $products = $query->paginate($perPage);
        $trashCount = Product::onlyTrashed()->count();

        return ProductResource::collection($products)->additional([
            'trash_count' => $trashCount,
        ]);
    }

    /**
     * Hiển thị chi tiết một sản phẩm.
     * GET /api/products/{id}
     */
    public function show($id): JsonResponse
    {
        try {
            $product = Product::with(['category', 'brand', 'sizes', 'allowedToppings'])->findOrFail($id);

            return response()->json([
                'data' => new ProductResource($product),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Không tìm thấy sản phẩm.',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Thêm sản phẩm mới.
     * POST /api/products
     */
    public function store(ProductRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $toppingIds = $request->input('topping_ids', null);
            unset($data['topping_ids']);

            if (isset($data['option_config']) && is_string($data['option_config'])) {
                $decoded = json_decode($data['option_config'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $data['option_config'] = $decoded;
                }
            }

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $product = Product::create($data);

            if (is_array($toppingIds)) {
                $product->allowedToppings()->sync($toppingIds);
            }

            $this->syncDefaultSizes($product);

            return response()->json([
                'message' => 'Thêm sản phẩm thành công!',
                'data' => new ProductResource($product->load(['category', 'brand', 'sizes', 'allowedToppings'])),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thêm sản phẩm thất bại!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sửa thông tin sản phẩm.
     * PUT|POST /api/products/{id}
     */
    public function update(ProductRequest $request, $id): JsonResponse
    {
        try {
            $product = Product::findOrFail($id);
            $data = $request->validated();
            $toppingIds = $request->input('topping_ids', null);
            unset($data['topping_ids']);

            if (isset($data['option_config']) && is_string($data['option_config'])) {
                $decoded = json_decode($data['option_config'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $data['option_config'] = $decoded;
                }
            }

            if ($request->hasFile('image')) {
                if ($product->image) {
                    Storage::disk('public')->delete($product->image);
                }
                $data['image'] = $request->file('image')->store('products', 'public');
            } else {
                unset($data['image']);
            }

            $product->update($data);

            if ($request->has('topping_ids')) {
                $product->allowedToppings()->sync(is_array($toppingIds) ? $toppingIds : []);
            }

            $this->syncDefaultSizes($product);

            return response()->json([
                'message' => 'Cập nhật sản phẩm thành công!',
                'data' => new ProductResource($product->load(['category', 'brand', 'sizes', 'allowedToppings'])),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật sản phẩm thất bại!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Đồng bộ bảng product_sizes (S/M/L) theo giá gốc/KM và size_up_price của sản phẩm để tránh lệch giá khi đặt đơn.
     */
    private function syncDefaultSizes(Product $product): void
    {
        $itemType = $product->option_config['item_type'] ?? null;
        if (!($product->is_customizable ?? true) || $itemType === 'bakery') {
            \App\Models\ProductSize::where('product_id', $product->id)->delete();
            return;
        }

        $base = ($product->sale_price !== null && (float) $product->sale_price > 0 && (float) $product->sale_price < (float) $product->price)
            ? (float) $product->sale_price
            : (float) $product->price;
        $up = (float) ($product->size_up_price ?? 6000);

        \App\Models\ProductSize::updateOrCreate(
            ['product_id' => $product->id, 'size_code' => 'S'],
            ['price' => max(0, $base - 4000), 'is_default' => false]
        );
        \App\Models\ProductSize::updateOrCreate(
            ['product_id' => $product->id, 'size_code' => 'M'],
            ['price' => $base, 'is_default' => true]
        );
        \App\Models\ProductSize::updateOrCreate(
            ['product_id' => $product->id, 'size_code' => 'L'],
            ['price' => $base + $up, 'is_default' => false]
        );
    }

    /**
     * Xóa mềm sản phẩm (vào thùng rác).
     * DELETE /api/products/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $product = Product::findOrFail($id);

            // Kiểm tra ràng buộc đơn hàng
            $orderCount = $product->orderDetails()->count();
            if ($orderCount > 0) {
                return response()->json([
                    'message' => "Không thể xóa! Sản phẩm này đã tồn tại trong {$orderCount} đơn hàng.",
                ], 400);
            }

            $product->delete();

            return response()->json([
                'message' => 'Xóa sản phẩm vào thùng rác thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa sản phẩm thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy danh sách sản phẩm trong thùng rác.
     * GET /api/products/trash
     */
    public function trash(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        $products = Product::onlyTrashed()
            ->with(['category', 'brand'])
            ->orderBy('deleted_at', 'desc')
            ->paginate($perPage);

        return ProductResource::collection($products);
    }

    /**
     * Khôi phục sản phẩm đã xóa mềm.
     * PUT|POST /api/products/{id}/restore
     */
    public function restore($id): JsonResponse
    {
        try {
            $product = Product::withTrashed()->findOrFail($id);
            $product->restore();

            return response()->json([
                'message' => 'Khôi phục sản phẩm thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Khôi phục sản phẩm thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa vĩnh viễn sản phẩm.
     * DELETE /api/products/{id}/force
     */
    public function forceDestroy($id): JsonResponse
    {
        try {
            $product = Product::withTrashed()->findOrFail($id);

            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $product->forceDelete();

            return response()->json([
                'message' => 'Đã xóa vĩnh viễn sản phẩm.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa vĩnh viễn thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy sản phẩm mới nhất.
     * GET /api/newProducts/{limit?}
     */
    public function getNewProducts($limit = 8): JsonResponse
    {
        $products = Product::with(['category', 'brand'])
            ->active()
            ->orderBy('id', 'desc')
            ->limit((int) $limit)
            ->get();

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }

    /**
     * Lấy sản phẩm khuyến mãi.
     * GET /api/saleProducts/{limit?}
     */
    public function getSaleProducts($limit = 8): JsonResponse
    {
        $products = Product::with(['category', 'brand'])
            ->active()
            ->whereNotNull('sale_price')
            ->where('sale_price', '>', 0)
            ->whereColumn('sale_price', '<', 'price')
            ->orderBy('id', 'desc')
            ->limit((int) $limit)
            ->get();

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }

    /**
     * Lấy sản phẩm nổi bật / bán chạy.
     * GET /api/hotProducts/{limit?}
     */
    public function getHotProducts($limit = 8): JsonResponse
    {
        $products = Product::with(['category', 'brand'])
            ->active()
            ->orderBy('is_best_seller', 'desc')
            ->orderBy('id', 'desc')
            ->limit((int) $limit)
            ->get();

        return response()->json([
            'data' => ProductResource::collection($products),
        ]);
    }
}
