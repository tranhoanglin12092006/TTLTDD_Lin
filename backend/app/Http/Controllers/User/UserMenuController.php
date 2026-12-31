<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\BannerController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\ToppingController;
use App\Http\Controllers\VoucherController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserMenuController extends Controller
{
    public function categories(Request $request)
    {
        return app(CategoryController::class)->index($request);
    }

    public function categoryDetail($id)
    {
        return app(CategoryController::class)->show($id);
    }

    public function brands(Request $request)
    {
        return app(BrandController::class)->index($request);
    }

    public function products(Request $request)
    {
        return app(ProductController::class)->index($request);
    }

    public function productDetail($id)
    {
        return app(ProductController::class)->show($id);
    }

    public function newProducts($limit = 10)
    {
        return app(ProductController::class)->getNewProducts($limit);
    }

    public function saleProducts($limit = 10)
    {
        return app(ProductController::class)->getSaleProducts($limit);
    }

    public function hotProducts($limit = 10)
    {
        return app(ProductController::class)->getHotProducts($limit);
    }

    public function toppings(Request $request)
    {
        return app(ToppingController::class)->index($request);
    }

    public function stores(Request $request)
    {
        return app(StoreController::class)->index($request);
    }

    public function banners(Request $request)
    {
        return app(BannerController::class)->index($request);
    }

    public function vouchers(Request $request)
    {
        return app(VoucherController::class)->index($request);
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        return app(VoucherController::class)->apply($request);
    }

    /**
     * Gộp dữ liệu Trang chủ trong 1 request duy nhất để tối ưu tốc độ tải trên Mobile
     * GET /api/home-bundle
     */
    public function homeBundle(): JsonResponse
    {
        $banners = \App\Models\Banner::where('status', true)->orderBy('id', 'desc')->limit(6)->get();
        $categories = \App\Models\Category::where('status', true)->orderBy('id', 'asc')->get();
        $products = \App\Models\Product::with('category:id,name,slug')
            ->where('status', true)
            ->orderByDesc('is_best_seller')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return response()->json([
            'data' => [
                'banners' => $banners,
                'categories' => \App\Http\Resources\CategoryResource::collection($categories),
                'products' => \App\Http\Resources\ProductResource::collection($products),
            ],
        ]);
    }
}
