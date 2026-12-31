<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderController;
use App\Http\Requests\OrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserOrderController extends Controller
{
    public function store(OrderRequest $request): JsonResponse
    {
        return app(OrderController::class)->store($request);
    }

    public function myOrders(Request $request): JsonResponse
    {
        return app(OrderController::class)->myOrders($request);
    }

    public function show($id): JsonResponse
    {
        return app(OrderController::class)->show($id);
    }

    public function cancel($id): JsonResponse
    {
        return app(OrderController::class)->cancel($id);
    }
}
