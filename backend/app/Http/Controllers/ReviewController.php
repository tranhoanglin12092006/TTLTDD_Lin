<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Danh sách đánh giá đồ uống (có phân trang, lọc sao, lọc sản phẩm)
     * GET /api/reviews
     */
    public function index(Request $request): JsonResponse
    {
        $query = Review::with(['user', 'product'])->orderBy('id', 'desc');

        if ($request->boolean('active_only')) {
            $query->where('status', true);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->input('product_id'));
        }

        if ($request->filled('rating') && $request->input('rating') !== 'all') {
            $query->where('rating', (int) $request->input('rating'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                  ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $reviews = $query->paginate($perPage);

        return response()->json([
            'data' => $reviews->items(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
                'from' => $reviews->firstItem() ?? 0,
                'to' => $reviews->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Khách hàng gửi đánh giá đồ uống (hoặc admin tạo mẫu)
     * POST /api/reviews
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'order_id' => 'nullable|exists:orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ], [
            'product_id.required' => 'Vui lòng chọn đồ uống cần đánh giá.',
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.min' => 'Số sao tối thiểu là 1.',
            'rating.max' => 'Số sao tối đa là 5.',
        ]);

        $user = Auth::guard('sanctum')->user();
        $validated['user_id'] = $user?->id ?? $request->input('user_id');
        $validated['status'] = true;

        $review = Review::create($validated);

        return response()->json([
            'message' => 'Gửi đánh giá thành công!',
            'data' => $review->load(['user', 'product']),
        ], 201);
    }

    /**
     * Ẩn / Hiện đánh giá (Duyệt hiển thị)
     * PATCH /api/reviews/{id}/toggle
     */
    public function toggleStatus($id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $review->update(['status' => !$review->status]);

        return response()->json([
            'message' => $review->status ? 'Đã hiển thị đánh giá.' : 'Đã ẩn đánh giá.',
            'data' => $review,
        ]);
    }

    /**
     * Admin phản hồi đánh giá khách hàng.
     * POST /api/reviews/{id}/reply
     */
    public function reply(Request $request, $id): JsonResponse
    {
        $request->validate(['admin_reply' => 'required|string|max:1000']);
        $review = Review::findOrFail($id);
        $review->update([
            'admin_reply' => $request->input('admin_reply'),
            'replied_at' => now(),
        ]);

        return response()->json([
            'message' => 'Đã phản hồi đánh giá.',
            'data' => $review->fresh(['user', 'product']),
        ]);
    }

    /**
     * Xóa đánh giá
     * DELETE /api/reviews/{id}
     */
    public function destroy($id): JsonResponse
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return response()->json([
            'message' => 'Đã xóa đánh giá.',
        ]);
    }
}
