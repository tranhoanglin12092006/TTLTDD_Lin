<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\VoucherController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminVoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return app(VoucherController::class)->index($request);
    }

    public function store(Request $request): JsonResponse
    {
        return app(VoucherController::class)->store($request);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return app(VoucherController::class)->update($request, $id);
    }
}
