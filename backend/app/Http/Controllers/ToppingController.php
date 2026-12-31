<?php

namespace App\Http\Controllers;

use App\Models\Topping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ToppingController extends Controller
{
    /**
     * Danh sách topping (có hỗ trợ phân trang)
     * GET /api/toppings
     */
    public function index(Request $request): JsonResponse
    {
        $query = Topping::with('categories')->orderBy('id', 'asc');

        if ($request->boolean('active_only')) {
            $query->active();
        }

        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            $query->whereHas('categories', fn($q) => $q->where('categories.id', $catId));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->boolean('all') || $request->input('per_page') === 'all') {
            $toppings = $query->get();
            return response()->json([
                'data' => $toppings,
            ]);
        }

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $toppings = $query->paginate($perPage);

        return response()->json([
            'data' => $toppings->items(),
            'meta' => [
                'current_page' => $toppings->currentPage(),
                'last_page' => $toppings->lastPage(),
                'per_page' => $toppings->perPage(),
                'total' => $toppings->total(),
                'from' => $toppings->firstItem() ?? 0,
                'to' => $toppings->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Thêm mới topping
     * POST /api/toppings
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:toppings,name',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status' => 'required|boolean',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
        ], [
            'name.required' => 'Vui lòng nhập tên topping.',
            'name.unique' => 'Topping này đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá topping.',
            'price.numeric' => 'Giá topping phải là số.',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('toppings', 'public');
        }

        $topping = Topping::create($validated);

        if ($request->has('category_ids')) {
            $topping->categories()->sync((array) $request->input('category_ids', []));
        }

        return response()->json([
            'message' => 'Thêm topping thành công!',
            'data' => $topping->load('categories'),
        ], 201);
    }

    /**
     * Chi tiết topping
     * GET /api/toppings/{id}
     */
    public function show($id): JsonResponse
    {
        $topping = Topping::with('categories')->findOrFail($id);

        return response()->json([
            'data' => $topping,
        ]);
    }

    /**
     * Cập nhật topping
     * PUT|POST /api/toppings/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $topping = Topping::with('categories')->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('toppings', 'name')->ignore($id),
            ],
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:4096',
            'status' => 'required|boolean',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
        ], [
            'name.required' => 'Vui lòng nhập tên topping.',
            'name.unique' => 'Topping này đã tồn tại.',
            'price.required' => 'Vui lòng nhập giá topping.',
            'price.numeric' => 'Giá topping phải là số.',
        ]);

        if ($request->hasFile('image')) {
            if ($topping->image) {
                Storage::disk('public')->delete($topping->image);
            }
            $validated['image'] = $request->file('image')->store('toppings', 'public');
        } else {
            unset($validated['image']);
        }

        $topping->update($validated);

        if ($request->has('category_ids')) {
            $topping->categories()->sync((array) $request->input('category_ids', []));
        }

        return response()->json([
            'message' => 'Cập nhật topping thành công!',
            'data' => $topping->fresh('categories'),
        ]);
    }

    /**
     * Xóa topping
     * DELETE /api/toppings/{id}
     */
    public function destroy($id): JsonResponse
    {
        $topping = Topping::with('categories')->findOrFail($id);
        $topping->delete();

        return response()->json([
            'message' => 'Xóa topping thành công!',
        ]);
    }
}
