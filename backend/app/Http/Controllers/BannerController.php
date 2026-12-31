<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BannerController extends Controller
{
    /**
     * Danh sách Banner quảng cáo (có phân trang)
     * GET /api/banners
     */
    public function index(Request $request): JsonResponse
    {
        $query = Banner::orderBy('sort_order', 'asc')->orderBy('id', 'desc');

        if ($request->boolean('active_only')) {
            $query->where('status', true);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('subtitle', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('all') || $request->input('per_page') === 'all') {
            return response()->json(['data' => $query->get()]);
        }

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $banners = $query->paginate($perPage);

        return response()->json([
            'data' => $banners->items(),
            'meta' => [
                'current_page' => $banners->currentPage(),
                'last_page' => $banners->lastPage(),
                'per_page' => $banners->perPage(),
                'total' => $banners->total(),
                'from' => $banners->firstItem() ?? 0,
                'to' => $banners->lastItem() ?? 0,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'link_type' => 'nullable|in:none,product,category,voucher',
            'link_value' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|boolean',
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề banner.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('banners', 'public');
        }

        $banner = Banner::create($validated);

        return response()->json([
            'message' => 'Thêm banner thành công!',
            'data' => $banner,
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $banner = Banner::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'link_type' => 'nullable|in:none,product,category,voucher',
            'link_value' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|boolean',
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề banner.',
        ]);

        if ($request->hasFile('image')) {
            if ($banner->image) {
                Storage::disk('public')->delete($banner->image);
            }
            $validated['image'] = $request->file('image')->store('banners', 'public');
        } else {
            unset($validated['image']);
        }

        $banner->update($validated);

        return response()->json([
            'message' => 'Cập nhật banner thành công!',
            'data' => $banner,
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $banner = Banner::findOrFail($id);
        if ($banner->image) {
            Storage::disk('public')->delete($banner->image);
        }
        $banner->delete();

        return response()->json([
            'message' => 'Đã xóa banner.',
        ]);
    }
}
