<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        return app(AuthController::class)->login($request);
    }

    public function googleLogin(Request $request): JsonResponse
    {
        return app(AuthController::class)->googleLogin($request);
    }

    public function googleRedirect(Request $request)
    {
        return app(AuthController::class)->googleRedirect($request);
    }

    public function googleCallback(Request $request)
    {
        return app(AuthController::class)->googleCallback($request);
    }

    public function register(Request $request): JsonResponse
    {
        return app(AuthController::class)->register($request);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        return app(AuthController::class)->forgotPassword($request);
    }

    public function profile(Request $request): JsonResponse
    {
        return app(AuthController::class)->profile($request);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        return app(AuthController::class)->updateProfile($request);
    }

    public function changePassword(Request $request): JsonResponse
    {
        return app(AuthController::class)->changePassword($request);
    }

    public function refreshToken(Request $request): JsonResponse
    {
        return app(AuthController::class)->refreshToken($request);
    }

    public function logout(Request $request): JsonResponse
    {
        return app(AuthController::class)->logout($request);
    }
}
