<?php

use App\Http\Controllers\Admin\AdminChatController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminExtrasController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminShipperController;
use App\Http\Controllers\Admin\AdminVoucherController;
use App\Http\Controllers\OrderController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WEB ROUTES & ADMIN APIs (PHẦN CỦA ADMIN)
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect('/admin');
});

// Giao diện Web Admin
Route::prefix('admin')->group(function () {
    $tabs = [
        '/', 'dashboard', 'products', 'categories', 'brands', 'orders',
        'users', 'toppings', 'vouchers', 'stores', 'banners', 'reviews',
        'dispatch', 'cod', 'staff', 'customers', 'reports', 'settings',
    ];

    Route::get('/', fn() => view('admin.index', ['currentTab' => 'dashboard']));

    foreach ($tabs as $tab) {
        if ($tab === '/') continue;
        Route::get('/' . $tab, fn() => view('admin.index', ['currentTab' => $tab]));
    }
});

// Giao diện Web Shipper
Route::get('/shipper', fn() => view('shipper.index'));

// ==================== WEB ADMIN PORTAL APIS (/admin-api/*) ====================
Route::prefix('admin-api')
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->group(function () {
        Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);
        Route::patch('/orders/{id}/lifecycle', [OrderController::class, 'transitionLifecycle']);
        Route::post('/orders/{id}/refund', [OrderController::class, 'refund']);
        Route::delete('/orders/{id}', [OrderController::class, 'destroy']);
    });

// ==================== ADMIN APIs (/api/admin/*) ====================
Route::prefix('api/admin')
    ->middleware(['auth:sanctum', 'role:admin,branch_manager,staff'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'stats']);

        // Quản lý đơn hàng & điều phối
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{id}', [AdminOrderController::class, 'show']);
        Route::patch('/orders/{id}/lifecycle', [AdminOrderController::class, 'transitionLifecycle']);
        Route::post('/orders/{id}/confirm-payment', [AdminOrderController::class, 'confirmPayment']);
        Route::post('/dispatch/{orderId}/assign', [AdminOrderController::class, 'assignShipper']);

        // Quản lý sản phẩm, danh mục & topping
        Route::get('/products', [AdminProductController::class, 'index']);
        Route::post('/products', [AdminProductController::class, 'store']);
        Route::put('/products/{id}', [AdminProductController::class, 'update']);
        Route::delete('/products/{id}', [AdminProductController::class, 'destroy']);
        Route::get('/categories', [AdminProductController::class, 'categories']);
        Route::post('/categories', [AdminProductController::class, 'storeCategory']);
        Route::get('/toppings', [AdminProductController::class, 'toppings']);
        Route::put('/toppings/{id}', [AdminProductController::class, 'updateTopping']);

        // Quản lý khuyến mãi
        Route::get('/vouchers', [AdminVoucherController::class, 'index']);
        Route::post('/vouchers', [AdminVoucherController::class, 'store']);
        Route::put('/vouchers/{id}', [AdminVoucherController::class, 'update']);

        // Quản lý shipper & người dùng
        Route::get('/shippers', [AdminShipperController::class, 'indexShippers']);
        Route::put('/users/{id}/toggle-lock', [AdminShipperController::class, 'toggleUserLock']);

        // Báo cáo & đối soát COD
        Route::get('/reports/overview', [AdminReportController::class, 'overview']);
        Route::get('/reports/peak-hours', [AdminExtrasController::class, 'peakHours']);
        Route::get('/ingredients', [AdminExtrasController::class, 'ingredients']);
        Route::get('/banners', [AdminExtrasController::class, 'banners']);
        Route::put('/banners/{id}/toggle', [AdminExtrasController::class, 'toggleBanner']);
        Route::get('/reviews', [AdminExtrasController::class, 'reviews']);

        // Hỗ trợ khách hàng (AI Chat & Handoff)
        Route::get('/chat/stats', [AdminChatController::class, 'stats']);
        Route::get('/chat/conversations', [AdminChatController::class, 'conversations']);
        Route::get('/chat/conversations/{id}/messages', [AdminChatController::class, 'messages']);
        Route::post('/chat/conversations/{id}/claim', [AdminChatController::class, 'claim']);
        Route::post('/chat/conversations/{id}/reply', [AdminChatController::class, 'reply']);
        Route::post('/chat/conversations/{id}/resolve', [AdminChatController::class, 'resolve']);

        Route::get('/cod-settlements', [AdminShipperController::class, 'codIndex']);
        Route::post('/cod-settlements/{id}/confirm', [AdminShipperController::class, 'codConfirm']);
    });
