<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\LoginHistory;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Đăng nhập bằng Email hoặc Số điện thoại (cho cả Admin, Staff, Shipper, Member).
     * POST /api/login hoặc POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'nullable|string',
            'phone' => 'nullable|string',
            'identifier' => 'nullable|string',
            'password' => 'required|string',
        ]);

        $identifier = trim((string) ($request->input('identifier') ?? $request->input('email') ?? $request->input('phone')));
        if ($identifier === '') {
            return response()->json(['message' => 'Vui lòng nhập email hoặc số điện thoại.'], 422);
        }

        $user = User::with(['store', 'shipper', 'staffProfile'])
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            LoginHistory::create([
                'user_id' => $user?->id,
                'email' => $identifier,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'failed',
                'logged_in_at' => now(),
            ]);

            return response()->json([
                'message' => 'Tài khoản hoặc mật khẩu không chính xác.',
            ], 401);
        }

        if (!$user->status) {
            LoginHistory::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => 'blocked',
                'logged_in_at' => now(),
            ]);

            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa.',
            ], 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('auth_token', ['*'], now()->addDays(7))->plainTextToken;
        $refreshToken = Str::random(64);

        LoginHistory::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
            'logged_in_at' => now(),
        ]);

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'access_token' => $token,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'user' => array_merge((new UserResource($user))->toArray($request), [
                'store_id' => $user->store_id,
                'store' => $user->store,
                'shipper' => $user->shipper,
                'staff_profile' => $user->staffProfile,
                'loyalty_points' => $user->loyalty_points ?? 0,
                'loyalty_tier' => $user->loyalty_tier ?? 'bronze',
            ]),
        ]);
    }

    /**
     * Đăng nhập / Đăng ký nhanh bằng Google (id_token hoặc access_token từ Google OAuth).
     * POST /api/auth/google
     */
    public function googleLogin(Request $request): JsonResponse
    {
        $request->validate([
            'id_token' => 'nullable|string',
            'access_token' => 'nullable|string',
        ]);

        $idToken = trim((string) $request->input('id_token', ''));
        $accessToken = trim((string) $request->input('access_token', ''));

        if ($idToken === '' && $accessToken === '') {
            return response()->json(['message' => 'Thiếu id_token hoặc access_token từ Google.'], 422);
        }

        $googleUser = null;
        if ($idToken !== '') {
            $res = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->timeout(10)
                ->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
            if ($res->successful()) {
                $googleUser = $res->json();
                $configuredClientId = (string) config('services.google.client_id');
                if ($configuredClientId !== '' && ($googleUser['aud'] ?? '') !== $configuredClientId) {
                    return response()->json(['message' => 'Token Google không khớp Client ID ứng dụng.'], 401);
                }
            }
        } elseif ($accessToken !== '') {
            $res = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->withToken($accessToken)
                ->timeout(10)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');
            if ($res->successful()) {
                $googleUser = $res->json();
            }
        }

        if (!$googleUser || empty($googleUser['email']) || empty($googleUser['sub'])) {
            return response()->json(['message' => 'Không xác thực được tài khoản Google.'], 401);
        }

        $email = strtolower(trim((string) $googleUser['email']));
        $googleId = (string) $googleUser['sub'];
        $name = trim((string) ($googleUser['name'] ?? explode('@', $email)[0]));
        $avatar = $googleUser['picture'] ?? null;

        $user = User::with(['store', 'shipper', 'staffProfile'])
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if (!$user) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $avatar,
                'password' => Hash::make(Str::random(24)),
                'role' => 'customer',
                'status' => true,
                'email_verified_at' => now(),
                'loyalty_points' => 20,
                'loyalty_tier' => 'bronze',
            ]);
            $user->load(['store', 'shipper', 'staffProfile']);
        } else {
            if (!$user->status) {
                return response()->json(['message' => 'Tài khoản của bạn đã bị khóa.'], 403);
            }
            $updates = ['last_login_at' => now()];
            if (!$user->google_id) $updates['google_id'] = $googleId;
            if (!$user->avatar && $avatar) $updates['avatar'] = $avatar;
            $user->update($updates);
        }

        $token = $user->createToken('auth_token', ['*'], now()->addDays(7))->plainTextToken;
        $refreshToken = Str::random(64);

        LoginHistory::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
            'logged_in_at' => now(),
        ]);

        return response()->json([
            'message' => 'Đăng nhập Google thành công.',
            'access_token' => $token,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'user' => array_merge((new UserResource($user))->toArray($request), [
                'store_id' => $user->store_id,
                'store' => $user->store,
                'shipper' => $user->shipper,
                'staff_profile' => $user->staffProfile,
                'loyalty_points' => $user->loyalty_points ?? 0,
                'loyalty_tier' => $user->loyalty_tier ?? 'bronze',
            ]),
        ]);
    }

    /**
     * Bắt đầu luồng Google OAuth qua HTTPS callback của Laravel (tương thích Expo Go).
     * GET /api/auth/google/redirect?app_redirect=...
     */
    public function googleRedirect(Request $request)
    {
        $clientId = (string) config('services.google.client_id');
        $redirectUri = (string) (config('services.google.redirect_uri') ?: rtrim($request->getSchemeAndHttpHost(), '/') . '/api/auth/google/callback');
        $appRedirect = (string) $request->query('app_redirect', 'brew-atelier://login');

        if ($clientId === '') {
            return response('Chưa cấu hình GOOGLE_CLIENT_ID trên máy chủ.', 422);
        }

        $state = rtrim(strtr(base64_encode(json_encode(['app_redirect' => $appRedirect])), '+/', '-_'), '=');
        $params = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    /**
     * Nhận code từ Google, đổi lấy access_token/userinfo, tạo Sanctum token và quay lại app.
     * GET /api/auth/google/callback
     */
    public function googleCallback(Request $request)
    {
        $stateRaw = (string) $request->query('state', '');
        $stateJson = json_decode(base64_decode(strtr($stateRaw, '-_', '+/')), true) ?: [];
        $appRedirect = (string) ($stateJson['app_redirect'] ?? 'brew-atelier://login');
        $sep = str_contains($appRedirect, '?') ? '&' : '?';

        if ($request->filled('error')) {
            return redirect()->away($appRedirect . $sep . 'error=' . urlencode((string) $request->query('error')));
        }

        $code = (string) $request->query('code', '');
        $clientId = (string) config('services.google.client_id');
        $clientSecret = (string) config('services.google.client_secret');
        $redirectUri = (string) (config('services.google.redirect_uri') ?: rtrim($request->getSchemeAndHttpHost(), '/') . '/api/auth/google/callback');

        if ($code === '' || $clientId === '' || $clientSecret === '') {
            return redirect()->away($appRedirect . $sep . 'error=' . urlencode('Thiếu cấu hình Google OAuth trên máy chủ.'));
        }

        $tokenRes = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->asForm()
            ->timeout(15)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);

        $tokenBody = $tokenRes->json();
        $googleAccessToken = (string) ($tokenBody['access_token'] ?? '');
        if (!$tokenRes->successful() || $googleAccessToken === '') {
            $errMsg = $tokenBody['error_description'] ?? $tokenBody['error'] ?? 'Không đổi được token Google.';
            return redirect()->away($appRedirect . $sep . 'error=' . urlencode($errMsg));
        }

        $userRes = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->withToken($googleAccessToken)
            ->timeout(10)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        $googleUser = $userRes->json();
        if (!$userRes->successful() || empty($googleUser['email']) || empty($googleUser['sub'])) {
            return redirect()->away($appRedirect . $sep . 'error=' . urlencode('Không lấy được thông tin tài khoản Google.'));
        }

        $email = strtolower(trim((string) $googleUser['email']));
        $googleId = (string) $googleUser['sub'];
        $name = trim((string) ($googleUser['name'] ?? explode('@', $email)[0]));
        $avatar = $googleUser['picture'] ?? null;

        $user = User::where('google_id', $googleId)->orWhere('email', $email)->first();
        if (!$user) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $avatar,
                'password' => Hash::make(Str::random(24)),
                'role' => 'customer',
                'status' => true,
                'email_verified_at' => now(),
                'loyalty_points' => 20,
                'loyalty_tier' => 'bronze',
            ]);
        } else {
            if (!$user->status) {
                return redirect()->away($appRedirect . $sep . 'error=' . urlencode('Tài khoản của bạn đã bị khóa.'));
            }
            $updates = ['last_login_at' => now()];
            if (!$user->google_id) $updates['google_id'] = $googleId;
            if (!$user->avatar && $avatar) $updates['avatar'] = $avatar;
            $user->update($updates);
        }

        $sanctumToken = $user->createToken('auth_token', ['*'], now()->addDays(7))->plainTextToken;
        LoginHistory::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'success',
            'logged_in_at' => now(),
        ]);

        return redirect()->away($appRedirect . $sep . 'token=' . urlencode($sanctumToken));
    }

    /**
     * Đăng ký tài khoản người dùng mới.
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'password' => Hash::make($request->password),
            'role' => 'member',
            'status' => true,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng ký tài khoản thành công.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 201);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load(['store', 'shipper', 'staffProfile']);
        return response()->json([
            'user' => array_merge((new UserResource($user))->toArray($request), [
                'store_id' => $user->store_id,
                'store' => $user->store,
                'shipper' => $user->shipper,
                'staff_profile' => $user->staffProfile,
                'loyalty_points' => $user->loyalty_points ?? 0,
                'loyalty_tier' => $user->loyalty_tier ?? 'bronze',
            ]),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $destDir = public_path('avatars');
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            $file->move($destDir, $filename);
            $validated['avatar'] = 'avatars/' . $filename;
        } else {
            unset($validated['avatar']);
        }

        $user->update($validated);
        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công.',
            'user' => new UserResource($user->fresh()),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'new_password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        $user = $request->user();
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Mật khẩu hiện tại không đúng.'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        AuditLogService::record('auth.change_password', 'User', $user->id, null, null, $user->id);

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => 'required|email|exists:users,email']);
        $code = strtoupper(Str::random(6));
        return response()->json([
            'message' => 'Yêu cầu đặt lại mật khẩu đã được ghi nhận (mã xác nhận demo).',
            'demo_reset_code' => $code,
        ]);
    }

    public function refreshToken(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();
        $token = $user->createToken('auth_token', ['*'], now()->addDays(7))->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Đã đăng xuất thành công.']);
    }

    public function loginHistories(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $histories = LoginHistory::with('user')->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'data' => $histories->items(),
            'meta' => [
                'current_page' => $histories->currentPage(),
                'last_page' => $histories->lastPage(),
                'per_page' => $histories->perPage(),
                'total' => $histories->total(),
                'from' => $histories->firstItem() ?? 0,
                'to' => $histories->lastItem() ?? 0,
            ],
        ]);
    }
}
