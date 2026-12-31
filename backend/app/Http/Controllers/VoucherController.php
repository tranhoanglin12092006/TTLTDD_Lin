<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    /**
     * Danh sách voucher (có hỗ trợ phân trang)
     * GET /api/vouchers
     */
    public function index(Request $request): JsonResponse
    {
        $query = Voucher::orderBy('id', 'desc');

        if ($request->boolean('active_only')) {
            $query->active();
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('all') || $request->input('per_page') === 'all') {
            $vouchers = $query->get();
            return response()->json([
                'data' => $vouchers,
            ]);
        }

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $vouchers = $query->paginate($perPage);

        return response()->json([
            'data' => $vouchers->items(),
            'meta' => [
                'current_page' => $vouchers->currentPage(),
                'last_page' => $vouchers->lastPage(),
                'per_page' => $vouchers->perPage(),
                'total' => $vouchers->total(),
                'from' => $vouchers->firstItem() ?? 0,
                'to' => $vouchers->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Thêm mới voucher
     * POST /api/vouchers
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code',
            'name' => 'required|string|max:255',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:1',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'usage_limit' => 'required|integer|min:1',
            'status' => 'required|boolean',
        ], [
            'code.required' => 'Mã voucher là bắt buộc.',
            'code.unique' => 'Mã voucher này đã tồn tại.',
            'name.required' => 'Tên chương trình khuyến mãi là bắt buộc.',
            'discount_value.required' => 'Giá trị giảm giá là bắt buộc.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $voucher = Voucher::create($validated);

        return response()->json([
            'message' => 'Tạo mã voucher thành công!',
            'data' => $voucher,
        ], 201);
    }

    /**
     * Chi tiết voucher
     * GET /api/vouchers/{id}
     */
    public function show($id): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);

        return response()->json([
            'data' => $voucher,
        ]);
    }

    /**
     * Cập nhật voucher
     * PUT /api/vouchers/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vouchers', 'code')->ignore($id),
            ],
            'name' => 'required|string|max:255',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:1',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'usage_limit' => 'required|integer|min:1',
            'status' => 'required|boolean',
        ], [
            'code.required' => 'Mã voucher là bắt buộc.',
            'code.unique' => 'Mã voucher này đã tồn tại.',
            'name.required' => 'Tên chương trình khuyến mãi là bắt buộc.',
            'discount_value.required' => 'Giá trị giảm giá là bắt buộc.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $voucher->update($validated);

        return response()->json([
            'message' => 'Cập nhật voucher thành công!',
            'data' => $voucher,
        ]);
    }

    /**
     * Xóa voucher
     * DELETE /api/vouchers/{id}
     */
    public function destroy($id): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->delete();

        return response()->json([
            'message' => 'Xóa voucher thành công!',
        ]);
    }

    /**
     * Áp dụng mã voucher kiểm tra giảm giá (dành cho Mobile App)
     * POST /api/vouchers/apply
     */
    public function apply(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
            'order_amount' => 'required|numeric|min:0',
        ]);

        $code = strtoupper(trim($request->input('code')));
        $orderAmount = (float) $request->input('order_amount');

        $voucher = Voucher::where('code', $code)->first();

        if (!$voucher || !$voucher->status) {
            return response()->json(['message' => 'Mã giảm giá không hợp lệ hoặc đã bị khóa.'], 404);
        }

        if ($voucher->start_date && now()->lt($voucher->start_date)) {
            return response()->json(['message' => 'Chương trình ưu đãi chưa bắt đầu.'], 400);
        }

        if ($voucher->end_date && now()->gt($voucher->end_date)) {
            return response()->json(['message' => 'Mã giảm giá đã hết hạn sử dụng.'], 400);
        }

        if ($voucher->used_count >= $voucher->usage_limit) {
            return response()->json(['message' => 'Mã giảm giá đã hết lượt sử dụng.'], 400);
        }

        if ($orderAmount < (float) $voucher->min_order_amount) {
            return response()->json([
                'message' => 'Đơn hàng tối thiểu ' . number_format($voucher->min_order_amount, 0, ',', '.') . 'đ để dùng mã này.',
            ], 400);
        }

        // Tính số tiền giảm
        $discount = 0;
        if ($voucher->discount_type === 'percent') {
            $discount = ($orderAmount * (float) $voucher->discount_value) / 100;
            if ($voucher->max_discount_amount && $discount > (float) $voucher->max_discount_amount) {
                $discount = (float) $voucher->max_discount_amount;
            }
        } else {
            $discount = min($orderAmount, (float) $voucher->discount_value);
        }

        return response()->json([
            'message' => 'Áp dụng mã giảm giá thành công!',
            'data' => [
                'voucher' => $voucher,
                'discount_amount' => $discount,
                'final_amount' => max(0, $orderAmount - $discount),
            ],
        ]);
    }
}
