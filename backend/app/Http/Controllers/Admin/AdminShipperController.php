<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CodSettlementController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\StaffShipperAdminController;
use App\Http\Controllers\UserController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminShipperController extends Controller
{
    public function indexShippers(Request $request): JsonResponse
    {
        return app(StaffShipperAdminController::class)->indexShippers($request);
    }

    public function toggleUserLock($id): JsonResponse
    {
        return app(UserController::class)->toggleLock($id);
    }

    public function codIndex(Request $request): JsonResponse
    {
        return app(CodSettlementController::class)->index($request);
    }

    public function codConfirm(Request $request, int $id): JsonResponse
    {
        return app(CodSettlementController::class)->confirm($request, $id);
    }
}
