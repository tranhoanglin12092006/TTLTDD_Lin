<?php

use App\Http\Controllers\ShipperAppController;
use App\Http\Controllers\User\PaymentController;
use App\Http\Controllers\User\UserAuthController;
use App\Http\Controllers\User\UserChatController;
use App\Http\Controllers\User\UserExtrasController;
use App\Http\Controllers\User\UserMenuController;
use App\Http\Controllers\User\UserOrderController;
use App\Http\Controllers\User\UserReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| USER / CUSTOMER APIs (& SHIPPER APP) - routes/api.php
|--------------------------------------------------------------------------
*/

// ==================== AUTHENTICATION & PROFILE ====================
Route::post('/login', [UserAuthController::class, 'login']);
Route::post('/auth/login', [UserAuthController::class, 'login']);
Route::post('/auth/google', [UserAuthController::class, 'googleLogin']);
Route::get('/auth/google/redirect', [UserAuthController::class, 'googleRedirect']);
Route::get('/auth/google/callback', [UserAuthController::class, 'googleCallback']);
Route::post('/register', [UserAuthController::class, 'register']);
Route::post('/auth/forgot-password', [UserAuthController::class, 'forgotPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [UserAuthController::class, 'profile']);
    Route::get('/profile', [UserAuthController::class, 'profile']);
    Route::put('/profile', [UserAuthController::class, 'updateProfile']);
    Route::post('/profile', [UserAuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [UserAuthController::class, 'changePassword']);
    Route::post('/auth/refresh', [UserAuthController::class, 'refreshToken']);
    Route::post('/logout', [UserAuthController::class, 'logout']);
    Route::post('/auth/logout', [UserAuthController::class, 'logout']);
});

// ==================== MENU, DANH MỤC, SẢN PHẨM, TOPPING, CỬA HÀNG ====================
Route::get('/home-bundle', [UserMenuController::class, 'homeBundle']);
Route::get('/categories', [UserMenuController::class, 'categories']);
Route::get('/categories/{id}', [UserMenuController::class, 'categoryDetail']);
Route::get('/brands', [UserMenuController::class, 'brands']);

Route::get('/products', [UserMenuController::class, 'products']);
Route::get('/products/{id}', [UserMenuController::class, 'productDetail']);
Route::get('/newProducts/{limit?}', [UserMenuController::class, 'newProducts']);
Route::get('/saleProducts/{limit?}', [UserMenuController::class, 'saleProducts']);
Route::get('/hotProducts/{limit?}', [UserMenuController::class, 'hotProducts']);

Route::get('/toppings', [UserMenuController::class, 'toppings']);
Route::get('/stores', [UserMenuController::class, 'stores']);
Route::get('/banners', [UserMenuController::class, 'banners']);

// ==================== VOUCHER & ĐÁNH GIÁ ====================
Route::get('/vouchers', [UserMenuController::class, 'vouchers']);
Route::post('/vouchers/apply', [UserMenuController::class, 'applyVoucher']);

Route::get('/reviews', [UserReviewController::class, 'index']);
Route::post('/reviews', [UserReviewController::class, 'store']);
Route::post('/shippers/{id}/reviews', [UserExtrasController::class, 'reviewShipper'])->middleware('auth:sanctum');
Route::post('/loyalty/redeem', [UserExtrasController::class, 'redeemLoyalty'])->middleware('auth:sanctum');

// ==================== AI CHAT HỖ TRỢ KHÁCH HÀNG ====================
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/chat/conversations/current', [UserChatController::class, 'current']);
    Route::get('/chat/conversations/{id}/messages', [UserChatController::class, 'messages']);
    Route::post('/chat/conversations/{id}/resume-bot', [UserChatController::class, 'resumeBot']);
    Route::post('/chat/messages', [UserChatController::class, 'sendMessage'])->middleware('throttle:20,1');
});

// ==================== THANH TOÁN ONLINE (VNPay / MoMo / VietQR) ====================
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/payments/create', [PaymentController::class, 'create']);
    Route::get('/payments/orders/{id}/status', [PaymentController::class, 'orderStatus']);
});
Route::get('/payments/vnpay/return', [PaymentController::class, 'vnpayReturn']);
Route::get('/payments/vnpay/ipn', [PaymentController::class, 'vnpayIpn']);
Route::get('/payments/momo/return', [PaymentController::class, 'momoReturn']);
Route::post('/payments/momo/ipn', [PaymentController::class, 'momoIpn']);
Route::post('/payments/zalopay/callback', [PaymentController::class, 'zalopayCallback']);
Route::post('/payments/vietqr/webhook', [PaymentController::class, 'vietqrWebhook']);

// ==================== ĐƠN HÀNG CỦA KHÁCH HÀNG ====================
Route::post('/orders', [UserOrderController::class, 'store']);
Route::get('/orders/my', [UserOrderController::class, 'myOrders'])->middleware('auth:sanctum');
Route::patch('/orders/{id}/cancel', [UserOrderController::class, 'cancel'])->middleware('auth:sanctum');
Route::get('/orders/{id}', [UserOrderController::class, 'show']);

// ==================== SHIPPER APP APIS ====================
Route::prefix('shipper')->middleware(['auth:sanctum', 'role:shipper,admin'])->group(function () {
    Route::get('/dashboard', [ShipperAppController::class, 'dashboard']);
    Route::patch('/work-status', [ShipperAppController::class, 'toggleWorkStatus']);
    Route::post('/location', [ShipperAppController::class, 'updateLocation']);
    Route::post('/assignments/{assignmentId}/accept', [ShipperAppController::class, 'acceptAssignment']);
    Route::post('/assignments/{assignmentId}/reject', [ShipperAppController::class, 'rejectAssignment']);
    Route::post('/orders/{orderId}/claim', [ShipperAppController::class, 'claimPoolOrder']);
    Route::get('/orders', [ShipperAppController::class, 'myDeliveries']);
    Route::patch('/orders/{orderId}/progress', [ShipperAppController::class, 'updateDeliveryProgress']);
    Route::post('/orders/{orderId}/fail', [ShipperAppController::class, 'reportFailure']);
    Route::get('/earnings', [ShipperAppController::class, 'earnings']);
    Route::get('/cod', [ShipperAppController::class, 'codHistory']);
    Route::get('/reviews', [ShipperAppController::class, 'reviews']);
    Route::get('/notifications', [ShipperAppController::class, 'notifications']);
});
