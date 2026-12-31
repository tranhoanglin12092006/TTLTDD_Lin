<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class BrandController extends Controller
{
    /**
     * Lấy danh sách thương hiệu có phân trang, tìm kiếm, lọc thùng rác.
     * GET /api/brands
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        if ($request->boolean('trashed') || $request->input('status') === 'trash') {
            $query = Brand::onlyTrashed()->orderBy('deleted_at', 'desc');
        } else {
            $query = Brand::orderBy('id', 'desc');

            if ($request->boolean('active_only')) {
                $query->active();
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $brands = $query->paginate($perPage);
        $trashCount = Brand::onlyTrashed()->count();

        return BrandResource::collection($brands)->additional([
            'trash_count' => $trashCount,
        ]);
    }

    /**
     * Thêm thương hiệu mới.
     * POST /api/brands
     */
    public function store(BrandRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('brands', 'public');
            }

            $brand = Brand::create($data);

            return response()->json([
                'message' => 'Thêm thương hiệu thành công.',
                'data' => new BrandResource($brand),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thêm thương hiệu thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy chi tiết thương hiệu theo ID.
     * GET /api/brands/{id}
     */
    public function show($id): BrandResource
    {
        $brand = Brand::findOrFail($id);

        return new BrandResource($brand);
    }

    /**
     * Cập nhật thương hiệu.
     * PUT|POST /api/brands/{id}
     */
    public function update(BrandRequest $request, $id): JsonResponse
    {
        try {
            $brand = Brand::findOrFail($id);
            $data = $request->validated();

            if ($request->hasFile('image')) {
                if ($brand->image) {
                    Storage::disk('public')->delete($brand->image);
                }
                $data['image'] = $request->file('image')->store('brands', 'public');
            } else {
                unset($data['image']);
            }

            $brand->update($data);

            return response()->json([
                'message' => 'Cập nhật thương hiệu thành công.',
                'data' => new BrandResource($brand),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật thương hiệu thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa mềm thương hiệu (đưa vào thùng rác).
     * DELETE /api/brands/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $brand = Brand::findOrFail($id);

            // Kiểm tra ràng buộc có sản phẩm không
            $productCount = $brand->products()->count();
            if ($productCount > 0) {
                return response()->json([
                    'message' => "Không thể xóa thương hiệu vì đang có {$productCount} sản phẩm liên kết.",
                ], 400);
            }

            $brand->delete();

            return response()->json([
                'message' => 'Xóa thương hiệu vào thùng rác thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa thương hiệu thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Khôi phục thương hiệu từ thùng rác.
     * PUT /api/brands/{id}/restore
     */
    public function restore($id): JsonResponse
    {
        try {
            $brand = Brand::onlyTrashed()->findOrFail($id);
            $brand->restore();

            return response()->json([
                'message' => 'Khôi phục thương hiệu thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Khôi phục thương hiệu thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa vĩnh viễn thương hiệu.
     * DELETE /api/brands/{id}/force
     */
    public function forceDelete($id): JsonResponse
    {
        try {
            $brand = Brand::withTrashed()->findOrFail($id);
            $brand->forceDelete();

            return response()->json([
                'message' => 'Đã xóa vĩnh viễn thương hiệu.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa vĩnh viễn thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
