<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Hiển thị danh sách người dùng có phân trang, tìm kiếm, lọc theo vai trò/trạng thái.
     * GET /api/users
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        if ($request->boolean('trashed') || $request->input('status') === 'trash') {
            $query = User::onlyTrashed()->orderBy('deleted_at', 'desc');
        } else {
            $query = User::orderBy('id', 'desc');

            if ($request->has('status') && $request->input('status') !== '' && $request->input('status') !== 'all') {
                $query->where('status', (bool) $request->input('status'));
            }
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->input('role') !== 'all') {
            $role = $request->input('role');
            if ($role === 'user') $role = 'member';
            $query->where('role', $role);
        }

        $users = $query->paginate($perPage);
        $trashCount = User::onlyTrashed()->count();

        return UserResource::collection($users)->additional([
            'trash_count' => $trashCount,
        ]);
    }

    /**
     * Lấy danh sách người dùng trong thùng rác.
     * GET /api/users/trash
     */
    public function trash(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));

        $query = User::onlyTrashed()->orderBy('deleted_at', 'desc');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate($perPage);

        return UserResource::collection($users);
    }

    /**
     * Hiển thị chi tiết một người dùng.
     * GET /api/users/{id}
     */
    public function show($id): UserResource
    {
        $user = User::withTrashed()->findOrFail($id);

        return new UserResource($user);
    }

    /**
     * Thêm người dùng mới.
     * POST /api/users
     */
    public function store(UserRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['password'] = Hash::make($data['password']);
            $data['status'] = $data['status'] ?? true;
            $data['role'] = $data['role'] ?? 'member';

            $user = User::create($data);

            return response()->json([
                'message' => 'Thêm người dùng thành công.',
                'data' => new UserResource($user),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thêm người dùng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cập nhật thông tin người dùng.
     * PUT /api/users/{id}
     */
    public function update(UserRequest $request, $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);
            $data = $request->validated();

            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user->update($data);

            return response()->json([
                'message' => 'Cập nhật người dùng thành công.',
                'data' => new UserResource($user),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật người dùng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa mềm người dùng.
     * DELETE /api/users/{id}
     */
    public function destroy($id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);
            $user->delete();

            return response()->json([
                'message' => 'Xóa người dùng vào thùng rác thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa người dùng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Khôi phục người dùng đã xóa mềm.
     * PUT|POST /api/users/{id}/restore
     */
    public function restore($id): JsonResponse
    {
        try {
            $user = User::onlyTrashed()->findOrFail($id);
            $user->restore();

            return response()->json([
                'message' => 'Khôi phục người dùng thành công.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Khôi phục người dùng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Xóa vĩnh viễn người dùng.
     * DELETE /api/users/{id}/force
     */
    public function forceDelete($id): JsonResponse
    {
        try {
            $user = User::withTrashed()->findOrFail($id);
            $user->forceDelete();

            return response()->json([
                'message' => 'Đã xóa vĩnh viễn người dùng.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Xóa vĩnh viễn người dùng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Khóa hoặc mở khóa tài khoản người dùng.
     * PUT /api/users/{id}/toggle-lock
     */
    public function toggleLock($id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);
            $user->status = !$user->status;
            $user->save();

            $msg = $user->status ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản thành công.';

            return response()->json([
                'message' => $msg,
                'data' => new UserResource($user),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thao tác thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Thay đổi vai trò người dùng (admin <-> member).
     * PUT /api/users/{id}/change-role
     */
    public function changeRole(Request $request, $id): JsonResponse
    {
        $request->validate([
            'role' => 'required|in:admin,member,user',
        ]);

        try {
            $user = User::findOrFail($id);
            $role = $request->input('role');
            if ($role === 'user') $role = 'member';

            $user->role = $role;
            $user->save();

            return response()->json([
                'message' => 'Thay đổi vai trò thành công.',
                'data' => new UserResource($user),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Thay đổi vai trò thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
