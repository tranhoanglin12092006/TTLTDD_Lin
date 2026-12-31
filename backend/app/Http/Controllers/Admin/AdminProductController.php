<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ToppingController;
use App\Http\Requests\ProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProductController extends Controller
{
    public function index(Request $request)
    {
        return app(ProductController::class)->index($request);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        return app(ProductController::class)->store($request);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return app(ProductController::class)->update($request, $id);
    }

    public function destroy($id): JsonResponse
    {
        return app(ProductController::class)->destroy($id);
    }

    public function categories(Request $request)
    {
        return app(CategoryController::class)->index($request);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        return app(CategoryController::class)->store($request);
    }

    public function toppings(Request $request)
    {
        return app(ToppingController::class)->index($request);
    }

    public function updateTopping(Request $request, $id): JsonResponse
    {
        return app(ToppingController::class)->update($request, $id);
    }
}
