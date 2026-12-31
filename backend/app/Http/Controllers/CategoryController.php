<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    /**
     * Lấy danh sách danh mục có phân trang, tìm kiếm, lọc thùng rác.
     * GET /api/categories
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        if ($request->boolean('trashed') || $request->input('status') === 'trash') {
            $query = Category::onlyTrashed()->with(['parent', 'toppings'])->orderBy('deleted_at', 'desc');
        } else {
            $query = Category::with(['parent', 'toppings'])->orderBy('id', 'desc');

            if ($request->boolean('active_only')) {
                $query->active();
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->paginate($perPage);
        $trashCount = Category::onlyTrashed()->count();

        return CategoryResource::collection($categories)->additional([
            'trash_count' => $trashCount,
        ]);
    }

    /**
     * Thêm danh mục mới.
     * POST /api/categories
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('categories', 'public');
            }

            $category = Category::create($data);

            if ($request->has('topping_ids')) {
                $category->toppings()->sync((array) $request->input('topping_ids', []));
            }

            return response()->json([
                'message' => 'Thêm danh mục thành công.',
                'data' => new CategoryResource($category->load(['parent', 'toppings'])),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thêm danh mục thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy chi tiết danh mục theo ID.
     * GET /api/categories/{id}
     */
    public function show($id): CategoryResource
    {
        $category = Category::with(['parent', 'children', 'toppings'])->findOrFail($id);

        return new CategoryResource($category);
    }

    /**
     * Cập nhật danh mục.
     * PUT|POST /api/categories/{id}
     */
    public function update(CategoryRequest $request, $id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);
            $data = $request->validated();

            if ($request->hasFile('image')) {
                if ($category->image) {
                    Storage::disk('public')->delete($category->image);
                }
                $data['image'] = $request->file('image')->store('categories', 'public');
            } else {
                unset($data['image']);
            }

            $category->update($data);

            if ($request->has('topping_ids')) {
                $category->toppings()->sync((array) $request->input('topping_ids', []));
            }

            return response()->json([
                'message' => 'Cập nhật danh mục thành công.',
                'data' => new CategoryResource($category->load(['parent', 'toppings'])),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật danh mục thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa mềm danh mục.
     * DELETE /api/categories/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $category = Category::findOrFail($id);

            // Kiểm tra ràng buộc sản phẩm
            $productCount = $category->products()->count();
            if ($productCount > 0) {
                return response()->json([
                    'message' => "Không thể xóa danh mục này vì đang có {$productCount} sản phẩm liên kết.",
                ], 400);
            }

            // Kiểm tra có danh mục con không
            $childrenCount = $category->children()->count();
            if ($childrenCount > 0) {
                return response()->json([
                    'message' => "Không thể xóa danh mục này vì đang có {$childrenCount} danh mục con.",
                ], 400);
            }

            $category->delete();

            return response()->json([
                'message' => 'Xóa danh mục vào thùng rác thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa danh mục thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Khôi phục danh mục đã xóa mềm.
     * PUT /api/categories/{id}/restore
     */
    public function restore($id): JsonResponse
    {
        try {
            $category = Category::onlyTrashed()->findOrFail($id);
            $category->restore();

            return response()->json([
                'message' => 'Khôi phục danh mục thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Khôi phục danh mục thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa vĩnh viễn danh mục.
     * DELETE /api/categories/{id}/force
     */
    public function forceDelete($id): JsonResponse
    {
        try {
            $category = Category::withTrashed()->findOrFail($id);
            $category->forceDelete();

            return response()->json([
                'message' => 'Đã xóa vĩnh viễn danh mục.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa vĩnh viễn thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy danh sách danh mục con của một danh mục.
     * GET /api/category/{id}/children
     */
    public function children($id): JsonResponse
    {
        $category = Category::findOrFail($id);

        return response()->json([
            'data' => CategoryResource::collection($category->children),
        ]);
    }

    /**
     * Lấy danh mục cha của một danh mục.
     * GET /api/category/{id}/parent
     */
    public function parent($id): JsonResponse
    {
        $category = Category::findOrFail($id);

        return response()->json([
            'data' => $category->parent ? new CategoryResource($category->parent) : null,
        ]);
    }
}
