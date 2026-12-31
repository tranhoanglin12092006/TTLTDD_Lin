<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Shipper;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffShipperAdminController extends Controller
{
    /**
     * Danh sách nhân viên (Admin/Quản lý chi nhánh/Pha chế).
     * GET /api/staff
     */
    public function indexStaff(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $query = StaffProfile::with(['user', 'store'])->orderBy('id', 'desc');

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->input('store_id'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('cccd', 'like', "%{$s}%")
                  ->orWhere('position', 'like', "%{$s}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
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

    public function storeStaff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,branch_manager,staff',
            'store_id' => 'nullable|exists:stores,id',
            'cccd' => 'nullable|string|max:20|unique:staff_profiles,cccd',
            'position' => 'required|string|max:100',
            'salary' => 'nullable|numeric|min:0',
            'hired_at' => 'nullable|date',
        ]);

        $profile = DB::transaction(function () use ($validated) {
            $roleModel = Role::where('slug', $validated['role'])->first();
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'role_id' => $roleModel?->id,
                'store_id' => $validated['store_id'] ?? null,
                'status' => true,
            ]);

            return StaffProfile::create([
                'user_id' => $user->id,
                'store_id' => $validated['store_id'] ?? null,
                'cccd' => $validated['cccd'] ?? null,
                'position' => $validated['position'],
                'salary' => $validated['salary'] ?? 0,
                'hired_at' => $validated['hired_at'] ?? today(),
                'status' => 'active',
            ]);
        });

        AuditLogService::record('staff.create', 'StaffProfile', $profile->id, null, $validated);
        return response()->json(['message' => 'Thêm nhân viên thành công!', 'data' => $profile->load(['user', 'store'])], 201);
    }

    public function updateStaff(Request $request, int $id): JsonResponse
    {
        $profile = StaffProfile::with('user')->findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'role' => 'required|in:admin,branch_manager,staff',
            'store_id' => 'nullable|exists:stores,id',
            'cccd' => ['nullable', 'string', 'max:20', Rule::unique('staff_profiles', 'cccd')->ignore($profile->id)],
            'position' => 'required|string|max:100',
            'salary' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,inactive,locked',
        ]);

        $profile->user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'role' => $validated['role'],
            'store_id' => $validated['store_id'] ?? null,
            'status' => $validated['status'] === 'active',
        ]);

        $profile->update([
            'store_id' => $validated['store_id'] ?? null,
            'cccd' => $validated['cccd'] ?? null,
            'position' => $validated['position'],
            'salary' => $validated['salary'] ?? 0,
            'status' => $validated['status'],
        ]);

        AuditLogService::record('staff.update', 'StaffProfile', $profile->id, null, $validated);
        return response()->json(['message' => 'Cập nhật nhân viên thành công!', 'data' => $profile->fresh(['user', 'store'])]);
    }

    public function destroyStaff(int $id): JsonResponse
    {
        $profile = StaffProfile::findOrFail($id);
        $profile->user?->update(['status' => false]);
        $profile->delete();
        return response()->json(['message' => 'Đã đưa nhân viên vào thùng rác.']);
    }

    /**
     * Danh sách Shipper (Admin).
     * GET /api/shippers
     */
    public function indexShippers(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $query = Shipper::with(['user', 'store'])
            ->withSum(['earnings as total_earnings' => fn($q) => $q->where('status', 'earned')], 'total_earning')
            ->withSum('codSettlements as cod_balance_due', 'balance_due')
            ->orderBy('id', 'desc');

        if ($request->boolean('trashed')) {
            $query->onlyTrashed();
        }
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->input('store_id'));
        }
        if ($request->filled('work_status') && $request->input('work_status') !== 'all') {
            $query->where('work_status', $request->input('work_status'));
        }
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('license_plate', 'like', "%{$s}%")
                  ->orWhere('cccd', 'like', "%{$s}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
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

    public function showShipper(int $id): JsonResponse
    {
        $shipper = Shipper::with(['user', 'store', 'orders.store', 'earnings', 'codSettlements'])->findOrFail($id);
        return response()->json(['data' => $shipper]);
    }

    public function storeShipper(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
            'password' => 'required|string|min:6',
            'store_id' => 'nullable|exists:stores,id',
            'cccd' => 'nullable|string|max:20|unique:shippers,cccd',
            'vehicle_type' => 'required|string|max:50',
            'license_plate' => 'required|string|max:30',
            'base_commission' => 'nullable|numeric|min:0',
            'hired_at' => 'nullable|date',
        ]);

        $shipper = DB::transaction(function () use ($validated) {
            $roleModel = Role::where('slug', 'shipper')->first();
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'shipper',
                'role_id' => $roleModel?->id,
                'store_id' => $validated['store_id'] ?? null,
                'status' => true,
            ]);

            return Shipper::create([
                'user_id' => $user->id,
                'store_id' => $validated['store_id'] ?? null,
                'cccd' => $validated['cccd'] ?? null,
                'vehicle_type' => $validated['vehicle_type'],
                'license_plate' => strtoupper($validated['license_plate']),
                'work_status' => 'idle',
                'base_commission' => $validated['base_commission'] ?? 15000,
                'hired_at' => $validated['hired_at'] ?? today(),
                'current_lat' => 10.7769,
                'current_lng' => 106.7009,
            ]);
        });

        AuditLogService::record('shipper.create', 'Shipper', $shipper->id, null, $validated);
        return response()->json(['message' => 'Thêm Shipper thành công!', 'data' => $shipper->load(['user', 'store'])], 201);
    }

    public function updateShipper(Request $request, int $id): JsonResponse
    {
        $shipper = Shipper::with('user')->findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($shipper->user_id)],
            'store_id' => 'nullable|exists:stores,id',
            'cccd' => ['nullable', 'string', 'max:20', Rule::unique('shippers', 'cccd')->ignore($shipper->id)],
            'vehicle_type' => 'required|string|max:50',
            'license_plate' => 'required|string|max:30',
            'work_status' => 'required|in:idle,busy,offline,locked',
            'base_commission' => 'nullable|numeric|min:0',
        ]);

        $shipper->user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'store_id' => $validated['store_id'] ?? null,
            'status' => $validated['work_status'] !== 'locked',
        ]);

        $shipper->update([
            'store_id' => $validated['store_id'] ?? null,
            'cccd' => $validated['cccd'] ?? null,
            'vehicle_type' => $validated['vehicle_type'],
            'license_plate' => strtoupper($validated['license_plate']),
            'work_status' => $validated['work_status'],
            'base_commission' => $validated['base_commission'] ?? 15000,
        ]);

        AuditLogService::record('shipper.update', 'Shipper', $shipper->id, null, $validated);
        return response()->json(['message' => 'Cập nhật Shipper thành công!', 'data' => $shipper->fresh(['user', 'store'])]);
    }

    public function destroyShipper(int $id): JsonResponse
    {
        $shipper = Shipper::findOrFail($id);
        $shipper->user?->update(['status' => false]);
        $shipper->delete();
        return response()->json(['message' => 'Đã đưa Shipper vào thùng rác.']);
    }
}
