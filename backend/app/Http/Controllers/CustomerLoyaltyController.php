<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerLoyaltyController extends Controller
{
    /**
     * Danh sách khách hàng kèm điểm, hạng thành viên, tổng chi tiêu & số đơn.
     * GET /api/customers
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $query = User::whereIn('role', ['member', 'user'])
            ->withCount('orders')
            ->orderBy('total_spent', 'desc');

        if ($request->filled('tier') && $request->input('tier') !== 'all') {
            $query->where('loyalty_tier', $request->input('tier'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $rows = $query->paginate($perPage);

        return response()->json([
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
                'from' => $rows->firstItem() ?? 0,
                'to' => $rows->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Chi tiết lịch sử đơn & lịch sử giao dịch điểm của khách hàng.
     * GET /api/customers/{id}
     */
    public function show(int $id): JsonResponse
    {
        $customer = User::with([
            'orders' => fn($q) => $q->orderBy('id', 'desc')->limit(20),
            'loyaltyTransactions' => fn($q) => $q->orderBy('id', 'desc')->limit(30),
        ])->findOrFail($id);

        return response()->json(['data' => $customer]);
    }

    /**
     * Điều chỉnh điểm thủ công cho khách hàng (bắt buộc ghi lý do & lưu log).
     * POST /api/customers/{id}/adjust-points
     */
    public function adjustPoints(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'points_change' => 'required|integer|not_in:0',
            'reason' => 'required|string|max:255',
        ], [
            'reason.required' => 'Bắt buộc nhập lý do điều chỉnh điểm.',
        ]);

        $user = User::findOrFail($id);
        $adminId = Auth::guard('sanctum')->id() ?? Auth::id() ?? 1;

        $updated = LoyaltyService::adjustManual($user, (int) $request->input('points_change'), $request->input('reason'), $adminId);

        return response()->json([
            'message' => 'Điều chỉnh điểm thành viên thành công!',
            'data' => $updated,
        ]);
    }
}
