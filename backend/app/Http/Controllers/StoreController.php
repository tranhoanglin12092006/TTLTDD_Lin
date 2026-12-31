<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    /**
     * Danh sách chi nhánh quán (hỗ trợ phân trang & thùng rác)
     * GET /api/stores
     */
    public function index(Request $request): JsonResponse
    {
        if ($request->boolean('trashed') || $request->input('status') === 'trash') {
            $query = Store::onlyTrashed()->orderBy('deleted_at', 'desc');
        } else {
            $query = Store::orderBy('id', 'desc');
            if ($request->boolean('active_only')) {
                $query->active();
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('all') || $request->input('per_page') === 'all') {
            return response()->json([
                'data' => $query->get(),
                'trash_count' => Store::onlyTrashed()->count(),
            ]);
        }

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $stores = $query->paginate($perPage);

        return response()->json([
            'data' => $stores->items(),
            'trash_count' => Store::onlyTrashed()->count(),
            'meta' => [
                'current_page' => $stores->currentPage(),
                'last_page' => $stores->lastPage(),
                'per_page' => $stores->perPage(),
                'total' => $stores->total(),
                'from' => $stores->firstItem() ?? 0,
                'to' => $stores->lastItem() ?? 0,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:stores,name',
            'address' => 'required|string|max:500',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'delivery_radius_km' => 'nullable|numeric|min:0.5|max:50',
            'phone' => 'nullable|string|max:20',
            'open_time' => 'required|string|max:10',
            'close_time' => 'required|string|max:10',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status' => 'required|boolean',
        ], [
            'name.required' => 'Vui lòng nhập tên chi nhánh quán.',
            'name.unique' => 'Tên chi nhánh này đã tồn tại.',
            'address.required' => 'Vui lòng nhập địa chỉ chi nhánh.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('stores', 'public');
        }

        $store = Store::create($validated);

        return response()->json([
            'message' => 'Thêm chi nhánh quán thành công!',
            'data' => $store,
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $store = Store::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('stores', 'name')->ignore($id)],
            'address' => 'required|string|max:500',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'delivery_radius_km' => 'nullable|numeric|min:0.5|max:50',
            'phone' => 'nullable|string|max:20',
            'open_time' => 'required|string|max:10',
            'close_time' => 'required|string|max:10',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status' => 'required|boolean',
        ], [
            'name.required' => 'Vui lòng nhập tên chi nhánh quán.',
            'name.unique' => 'Tên chi nhánh này đã tồn tại.',
            'address.required' => 'Vui lòng nhập địa chỉ chi nhánh.',
        ]);

        if ($request->hasFile('image')) {
            if ($store->image) {
                Storage::disk('public')->delete($store->image);
            }
            $validated['image'] = $request->file('image')->store('stores', 'public');
        } else {
            unset($validated['image']);
        }

        $store->update($validated);

        return response()->json([
            'message' => 'Cập nhật chi nhánh quán thành công!',
            'data' => $store,
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $store = Store::findOrFail($id);
        $store->delete();

        return response()->json([
            'message' => 'Đã đưa chi nhánh vào thùng rác.',
        ]);
    }

    public function restore($id): JsonResponse
    {
        $store = Store::withTrashed()->findOrFail($id);
        $store->restore();

        return response()->json([
            'message' => 'Khôi phục chi nhánh thành công.',
        ]);
    }

    public function forceDelete($id): JsonResponse
    {
        $store = Store::withTrashed()->findOrFail($id);
        if ($store->image) {
            Storage::disk('public')->delete($store->image);
        }
        $store->forceDelete();

        return response()->json([
            'message' => 'Đã xóa vĩnh viễn chi nhánh.',
        ]);
    }
}
