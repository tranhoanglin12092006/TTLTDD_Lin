<?php

namespace App\Http\Controllers;

use App\Models\CodSettlement;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CodSettlementController extends Controller
{
    /**
     * Danh sách bảng đối soát COD với shipper.
     * GET /api/cod-settlements
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $query = CodSettlement::with(['shipper.user', 'store', 'confirmer'])
            ->orderBy('settlement_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('store_id')) {
            $query->where('store_id', $request->input('store_id'));
        }
        if ($request->filled('shipper_id')) {
            $query->where('shipper_id', $request->input('shipper_id'));
        }
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('status', $request->input('status'));
        }

        $rows = $query->paginate($perPage);

        return response()->json([
            'summary' => [
                'total_cod_collected' => (float) CodSettlement::sum('total_cod_collected'),
                'total_settled' => (float) CodSettlement::sum('total_settled'),
                'total_balance_due' => (float) CodSettlement::sum('balance_due'),
            ],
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
     * Admin xác nhận đã thu tiền mặt COD từ shipper.
     * POST /api/cod-settlements/{id}/confirm
     */
    public function confirm(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:500',
        ]);

        $settlement = CodSettlement::findOrFail($id);
        $adminId = Auth::guard('sanctum')->id() ?? Auth::id() ?? 1;
        $amount = (float) $request->input('amount');

        $old = $settlement->only(['total_settled', 'balance_due', 'status']);
        $newSettled = (float) $settlement->total_settled + $amount;
        $balanceDue = max(0, (float) $settlement->total_cod_collected - $newSettled);

        $settlement->update([
            'total_settled' => $newSettled,
            'balance_due' => $balanceDue,
            'status' => $balanceDue <= 0 ? 'settled' : 'pending',
            'confirmed_by' => $adminId,
            'confirmed_at' => now(),
            'note' => $request->input('note') ?? $settlement->note,
        ]);

        AuditLogService::record('cod.confirm_settlement', 'CodSettlement', $settlement->id, $old, [
            'amount_added' => $amount,
            'balance_due' => $balanceDue,
            'note' => $request->input('note'),
        ], $adminId);

        return response()->json([
            'message' => $balanceDue <= 0 ? 'Đã đối soát hoàn tất 100% COD.' : 'Đã ghi nhận nộp một phần COD.',
            'data' => $settlement->fresh(['shipper.user', 'store', 'confirmer']),
        ]);
    }
}
