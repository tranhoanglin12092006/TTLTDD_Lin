<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    /**
     * Khởi tạo giao dịch thanh toán online thật (VNPay / MoMo / VietQR).
     * POST /api/payments/create
     */
    public function create(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'provider' => 'required|in:vnpay,momo,zalopay,vietqr',
        ]);

        $user = $request->user();
        $order = Order::findOrFail($data['order_id']);

        if ($order->user_id && $user && (int) $order->user_id !== (int) $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Bạn không có quyền thanh toán đơn hàng này.'], 403);
        }

        if ($order->payment_status === 'paid') {
            return response()->json([
                'message' => 'Đơn hàng này đã được thanh toán.',
                'data' => [
                    'already_paid' => true,
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'payment_status' => $order->payment_status,
                ],
            ]);
        }

        if (in_array($order->lifecycle_status, ['cancelled', 'failed'], true)) {
            return response()->json(['message' => 'Đơn hàng đã hủy hoặc thất bại, không thể thanh toán.'], 422);
        }

        $provider = $data['provider'];
        $amount = (int) round((float) $order->total_amount);
        $txRef = $order->order_code . '_' . time();

        if ($provider === 'vnpay') {
            return $this->createVnpayPayment($request, $order, $amount, $txRef);
        }

        if ($provider === 'momo') {
            return $this->createMomoPayment($request, $order, $amount, $txRef);
        }

        if ($provider === 'zalopay') {
            return $this->createZaloPayPayment($request, $order, $amount);
        }

        return $this->createVietQrPayment($order, $amount, $txRef);
    }

    /**
     * Kiểm tra trạng thái thanh toán thời gian thực của đơn hàng.
     * GET /api/payments/orders/{id}/status
     */
    public function orderStatus(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $order = Order::findOrFail($id);

        if ($order->user_id && $user && (int) $order->user_id !== (int) $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Bạn không có quyền xem đơn hàng này.'], 403);
        }

        $latestTx = PaymentTransaction::where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();

        // Nếu đang chờ ZaloPay Sandbox và chưa có callback về, chủ động truy vấn /v2/query
        if (($order->payment_status ?? 'unpaid') !== 'paid' && $latestTx && $latestTx->provider === 'zalopay' && $latestTx->status === 'pending') {
            $this->syncZaloPayStatus($latestTx);
            $order->refresh();
            $latestTx->refresh();
        }

        return response()->json([
            'data' => [
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status ?? 'unpaid',
                'total_amount' => (float) $order->total_amount,
                'latest_transaction' => $latestTx,
            ],
        ]);
    }

    /**
     * Return URL khi khách thanh toán xong trên cổng VNPay (mở trong WebView).
     * GET /api/payments/vnpay/return
     */
    public function vnpayReturn(Request $request): Response
    {
        $hashSecret = (string) config('services.vnpay.hash_secret');
        $inputData = $this->extractVnpayParams($request->query());
        $vnpSecureHash = (string) ($inputData['vnp_SecureHash'] ?? '');
        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);

        ksort($inputData);
        $hashData = $this->buildVnpayQuery($inputData);
        $calculatedHash = hash_hmac('sha512', $hashData, $hashSecret);

        $isValid = $hashSecret !== '' && hash_equals($calculatedHash, $vnpSecureHash);
        $responseCode = (string) ($inputData['vnp_ResponseCode'] ?? '');
        $txRef = (string) ($inputData['vnp_TxnRef'] ?? '');
        $gatewayNo = (string) ($inputData['vnp_TransactionNo'] ?? '');

        $success = false;
        $message = 'Chữ ký giao dịch không hợp lệ.';

        if ($isValid) {
            $tx = PaymentTransaction::where('transaction_ref', $txRef)->first();
            if ($tx) {
                if ($responseCode === '00') {
                    $this->markPaid($tx, $gatewayNo, $inputData);
                    $success = true;
                    $message = 'Thanh toán VNPay thành công!';
                } else {
                    $tx->update([
                        'status' => 'failed',
                        'gateway_transaction_no' => $gatewayNo ?: null,
                        'payload' => $inputData,
                    ]);
                    $message = 'Thanh toán VNPay không thành công (Mã lỗi: ' . $responseCode . ').';
                }
            } else {
                $message = 'Không tìm thấy giao dịch tương ứng.';
            }
        }

        $color = $success ? '#059669' : '#E11D48';
        $icon = $success ? '✓' : '✕';
        $html = "<!doctype html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>VNPay</title></head>"
            . "<body style='font-family:-apple-system,sans-serif;background:#FAF3EB;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;'>"
            . "<div style='background:#fff;border-radius:20px;padding:28px;max-width:360px;width:100%;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,0.08);'>"
            . "<div style='width:64px;height:64px;border-radius:32px;background:{$color};color:#fff;font-size:32px;line-height:64px;margin:0 auto 14px;'>{$icon}</div>"
            . "<h2 style='margin:0 0 8px;color:#1C1917;font-size:20px;'>{$message}</h2>"
            . "<p style='margin:0;color:#57534E;font-size:14px;'>Ứng dụng đang tự động cập nhật trạng thái đơn hàng...</p>"
            . "</div></body></html>";

        return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * IPN server-to-server của VNPay.
     * GET /api/payments/vnpay/ipn
     */
    public function vnpayIpn(Request $request): JsonResponse
    {
        $hashSecret = (string) config('services.vnpay.hash_secret');
        $inputData = $this->extractVnpayParams($request->query());
        $vnpSecureHash = (string) ($inputData['vnp_SecureHash'] ?? '');
        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);

        ksort($inputData);
        $calculatedHash = hash_hmac('sha512', $this->buildVnpayQuery($inputData), $hashSecret);

        if ($hashSecret === '' || !hash_equals($calculatedHash, $vnpSecureHash)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        $txRef = (string) ($inputData['vnp_TxnRef'] ?? '');
        $tx = PaymentTransaction::where('transaction_ref', $txRef)->first();
        if (!$tx) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found']);
        }

        $vnpAmount = (int) ($inputData['vnp_Amount'] ?? 0) / 100;
        if (abs($vnpAmount - (float) $tx->amount) > 1) {
            return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount']);
        }

        if ($tx->status === 'paid') {
            return response()->json(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        }

        if (($inputData['vnp_ResponseCode'] ?? '') === '00') {
            $this->markPaid($tx, (string) ($inputData['vnp_TransactionNo'] ?? ''), $inputData);
        } else {
            $tx->update(['status' => 'failed', 'payload' => $inputData]);
        }

        return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }

    /**
     * Return URL khi khách thanh toán xong trên MoMo WebView.
     * GET /api/payments/momo/return
     */
    public function momoReturn(Request $request): Response
    {
        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');
        $data = $request->query();

        $rawHash = "accessKey={$accessKey}"
            . "&amount=" . ($data['amount'] ?? '')
            . "&extraData=" . ($data['extraData'] ?? '')
            . "&message=" . ($data['message'] ?? '')
            . "&orderId=" . ($data['orderId'] ?? '')
            . "&orderInfo=" . ($data['orderInfo'] ?? '')
            . "&orderType=" . ($data['orderType'] ?? '')
            . "&partnerCode=" . ($data['partnerCode'] ?? '')
            . "&payType=" . ($data['payType'] ?? '')
            . "&requestId=" . ($data['requestId'] ?? '')
            . "&responseTime=" . ($data['responseTime'] ?? '')
            . "&resultCode=" . ($data['resultCode'] ?? '')
            . "&transId=" . ($data['transId'] ?? '');

        $signature = hash_hmac('sha256', $rawHash, $secretKey);
        $isValid = $secretKey !== '' && hash_equals($signature, (string) ($data['signature'] ?? ''));
        $success = false;
        $message = 'Chữ ký MoMo không hợp lệ.';

        if ($isValid) {
            $tx = PaymentTransaction::where('transaction_ref', (string) ($data['orderId'] ?? ''))->first();
            if ($tx && (int) ($data['resultCode'] ?? -1) === 0) {
                $this->markPaid($tx, (string) ($data['transId'] ?? ''), $data);
                $success = true;
                $message = 'Thanh toán MoMo thành công!';
            } else {
                $tx?->update(['status' => 'failed', 'payload' => $data]);
                $message = (string) ($data['message'] ?? 'Thanh toán MoMo thất bại hoặc đã hủy.');
            }
        }

        return $this->renderGatewayResultHtml('MoMo Sandbox', $success, $message);
    }

    /**
     * Callback server-to-server của ZaloPay Sandbox.
     * POST /api/payments/zalopay/callback
     */
    public function zalopayCallback(Request $request): JsonResponse
    {
        $key2 = (string) config('services.zalopay.key2');
        $dataStr = (string) $request->input('data', '');
        $reqMac = (string) $request->input('mac', '');

        $mac = hash_hmac('sha256', $dataStr, $key2);
        if ($key2 === '' || !hash_equals($mac, $reqMac)) {
            return response()->json(['return_code' => -1, 'return_message' => 'mac not equal']);
        }

        $dataJson = json_decode($dataStr, true) ?: [];
        $appTransId = (string) ($dataJson['app_trans_id'] ?? '');
        $zpTransId = (string) ($dataJson['zp_trans_id'] ?? '');

        $tx = PaymentTransaction::where('transaction_ref', $appTransId)->first();
        if ($tx) {
            $this->markPaid($tx, $zpTransId, $dataJson);
        }

        return response()->json(['return_code' => 1, 'return_message' => 'success']);
    }

    /**
     * IPN của MoMo.
     * POST /api/payments/momo/ipn
     */
    public function momoIpn(Request $request): JsonResponse
    {
        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');
        $data = $request->all();

        $rawHash = "accessKey={$accessKey}"
            . "&amount=" . ($data['amount'] ?? '')
            . "&extraData=" . ($data['extraData'] ?? '')
            . "&message=" . ($data['message'] ?? '')
            . "&orderId=" . ($data['orderId'] ?? '')
            . "&orderInfo=" . ($data['orderInfo'] ?? '')
            . "&orderType=" . ($data['orderType'] ?? '')
            . "&partnerCode=" . ($data['partnerCode'] ?? '')
            . "&payType=" . ($data['payType'] ?? '')
            . "&requestId=" . ($data['requestId'] ?? '')
            . "&responseTime=" . ($data['responseTime'] ?? '')
            . "&resultCode=" . ($data['resultCode'] ?? '')
            . "&transId=" . ($data['transId'] ?? '');

        $signature = hash_hmac('sha256', $rawHash, $secretKey);
        if ($secretKey === '' || !hash_equals($signature, (string) ($data['signature'] ?? ''))) {
            return response()->json(['message' => 'Invalid MoMo signature'], 400);
        }

        $tx = PaymentTransaction::where('transaction_ref', (string) ($data['orderId'] ?? ''))->first();
        if (!$tx) {
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        if ((int) ($data['resultCode'] ?? -1) === 0) {
            $this->markPaid($tx, (string) ($data['transId'] ?? ''), $data);
        } else {
            $tx->update(['status' => 'failed', 'payload' => $data]);
        }

        return response()->json(['message' => 'IPN processed']);
    }

    /**
     * Webhook đối soát tự động chuyển khoản VietQR (tương thích SePay / Casso).
     * POST /api/payments/vietqr/webhook
     */
    public function vietqrWebhook(Request $request): JsonResponse
    {
        $secret = (string) config('services.vietqr.webhook_secret');
        $authHeader = (string) $request->header('Authorization', '');
        $apiKeyHeader = (string) $request->header('X-Webhook-Secret', '');
        $provided = str_starts_with($authHeader, 'Apikey ')
            ? trim(substr($authHeader, 7))
            : $apiKeyHeader;

        if ($secret === '' || !hash_equals($secret, $provided)) {
            return response()->json(['message' => 'Unauthorized webhook'], 401);
        }

        $content = strtoupper((string) ($request->input('content') ?? $request->input('description') ?? ''));
        $amount = (float) ($request->input('transferAmount') ?? $request->input('amount') ?? 0);
        $gatewayTxId = (string) ($request->input('id') ?? $request->input('referenceCode') ?? '');

        if ($content === '' || $amount <= 0) {
            return response()->json(['message' => 'Ignored empty transaction'], 200);
        }

        // Tìm mã đơn hàng dạng MW... hoặc ORD... trong nội dung chuyển khoản
        $order = Order::where('payment_status', '!=', 'paid')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->first(fn ($o) => $o->order_code && str_contains($content, strtoupper($o->order_code)));

        if (!$order) {
            return response()->json(['message' => 'No matching pending order'], 200);
        }

        if ($amount + 1 < (float) $order->total_amount) {
            return response()->json(['message' => 'Transfer amount is less than order total'], 200);
        }

        $tx = PaymentTransaction::firstOrCreate(
            ['transaction_ref' => $order->order_code . '_VIETQR_' . ($gatewayTxId ?: time())],
            [
                'order_id' => $order->id,
                'provider' => 'vietqr',
                'amount' => $order->total_amount,
                'status' => 'pending',
            ]
        );

        $this->markPaid($tx, $gatewayTxId, $request->all());

        return response()->json([
            'success' => true,
            'order_code' => $order->order_code,
            'payment_status' => 'paid',
        ]);
    }

    private function createVnpayPayment(Request $request, Order $order, int $amount, string $txRef): JsonResponse
    {
        $tmnCode = (string) config('services.vnpay.tmn_code');
        $hashSecret = (string) config('services.vnpay.hash_secret');
        $vnpUrl = (string) config('services.vnpay.url');

        if ($tmnCode === '' || $hashSecret === '') {
            return response()->json([
                'message' => 'Cổng VNPay chưa được cấu hình. Vui lòng thêm VNPAY_TMN_CODE và VNPAY_HASH_SECRET vào backend/.env.',
                'configured' => false,
            ], 422);
        }

        $returnUrl = (string) config('services.vnpay.return_url');
        if ($returnUrl === '') {
            $returnUrl = rtrim($request->getSchemeAndHttpHost(), '/') . '/api/payments/vnpay/return';
        }

        PaymentTransaction::create([
            'order_id' => $order->id,
            'provider' => 'vnpay',
            'transaction_ref' => $txRef,
            'amount' => $amount,
            'status' => 'pending',
        ]);

        // Đồng bộ giờ GMT+7 theo máy chủ VNPay (tránh lệch giờ hệ thống làm vnp_ExpireDate bị quá hạn)
        $now = now('Asia/Ho_Chi_Minh')->addMinutes(60);
        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => $amount * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $request->ip() ?: '127.0.0.1',
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan don hang ' . $order->order_code,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $txRef,
            'vnp_ExpireDate' => $now->copy()->addMinutes(30)->format('YmdHis'),
        ];

        ksort($inputData);
        $query = $this->buildVnpayQuery($inputData);
        $secureHash = hash_hmac('sha512', $query, $hashSecret);
        $paymentUrl = $vnpUrl . '?' . $query . '&vnp_SecureHash=' . $secureHash;

        return response()->json([
            'data' => [
                'provider' => 'vnpay',
                'configured' => true,
                'transaction_ref' => $txRef,
                'payment_url' => $paymentUrl,
                'return_url' => $returnUrl,
                'amount' => $amount,
            ],
        ]);
    }

    private function createMomoPayment(Request $request, Order $order, int $amount, string $txRef): JsonResponse
    {
        $partnerCode = (string) config('services.momo.partner_code');
        $accessKey = (string) config('services.momo.access_key');
        $secretKey = (string) config('services.momo.secret_key');
        $endpoint = (string) config('services.momo.endpoint');

        if ($partnerCode === '' || $accessKey === '' || $secretKey === '') {
            return response()->json([
                'message' => 'Ví MoMo chưa được cấu hình. Vui lòng thêm MOMO_PARTNER_CODE, MOMO_ACCESS_KEY, MOMO_SECRET_KEY vào backend/.env.',
                'configured' => false,
            ], 422);
        }

        $baseHost = rtrim($request->getSchemeAndHttpHost(), '/');
        $redirectUrl = (string) (config('services.momo.redirect_url') ?: $baseHost . '/api/payments/momo/return');
        $ipnUrl = (string) (config('services.momo.ipn_url') ?: $baseHost . '/api/payments/momo/ipn');
        $requestId = $txRef;
        $orderInfo = 'Thanh toan don hang ' . $order->order_code;
        $requestType = 'payWithMethod';
        $extraData = '';

        $rawHash = "accessKey={$accessKey}&amount={$amount}&extraData={$extraData}&ipnUrl={$ipnUrl}&orderId={$txRef}&orderInfo={$orderInfo}&partnerCode={$partnerCode}&redirectUrl={$redirectUrl}&requestId={$requestId}&requestType={$requestType}";
        $signature = hash_hmac('sha256', $rawHash, $secretKey);

        $response = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->timeout(15)
            ->post($endpoint, [
                'partnerCode' => $partnerCode,
                'partnerName' => 'MilkyWay Cafe',
                'storeId' => 'MilkyWayStore',
                'requestId' => $requestId,
                'amount' => $amount,
                'orderId' => $txRef,
                'orderInfo' => $orderInfo,
                'redirectUrl' => $redirectUrl,
                'ipnUrl' => $ipnUrl,
                'lang' => 'vi',
                'extraData' => $extraData,
                'requestType' => $requestType,
                'signature' => $signature,
            ]);

        $body = $response->json();
        if (!$response->successful() || empty($body['payUrl'])) {
            return response()->json([
                'message' => $body['message'] ?? 'Không thể khởi tạo giao dịch MoMo.',
                'configured' => true,
            ], 422);
        }

        PaymentTransaction::create([
            'order_id' => $order->id,
            'provider' => 'momo',
            'transaction_ref' => $txRef,
            'amount' => $amount,
            'status' => 'pending',
            'payload' => $body,
        ]);

        return response()->json([
            'data' => [
                'provider' => 'momo',
                'configured' => true,
                'transaction_ref' => $txRef,
                'payment_url' => $body['payUrl'],
                'deeplink' => $body['deeplink'] ?? null,
                'qr_code_url' => $body['qrCodeUrl'] ?? null,
                'amount' => $amount,
            ],
        ]);
    }

    private function createZaloPayPayment(Request $request, Order $order, int $amount): JsonResponse
    {
        $appId = (int) config('services.zalopay.app_id');
        $key1 = (string) config('services.zalopay.key1');
        $endpoint = (string) config('services.zalopay.endpoint');

        if ($appId <= 0 || $key1 === '') {
            return response()->json([
                'message' => 'ZaloPay Sandbox chưa được cấu hình. Vui lòng thêm ZALOPAY_APP_ID và ZALOPAY_KEY1 vào backend/.env.',
                'configured' => false,
            ], 422);
        }

        $baseHost = rtrim($request->getSchemeAndHttpHost(), '/');
        $callbackUrl = (string) (config('services.zalopay.callback_url') ?: $baseHost . '/api/payments/zalopay/callback');
        $redirectUrl = (string) (config('services.zalopay.redirect_url') ?: $baseHost . '/api/payments/vnpay/return');

        $appTransId = now('Asia/Ho_Chi_Minh')->format('ymd') . '_' . $order->id . '_' . random_int(1000, 9999);
        $appUser = (string) ($order->phone ?: ('user_' . ($order->user_id ?? 'guest')));
        $appTime = (int) round(microtime(true) * 1000);
        $embedData = json_encode(['redirecturl' => $redirectUrl], JSON_UNESCAPED_SLASHES);
        $item = json_encode([['itemid' => (string) $order->order_code, 'itemname' => 'Don hang ' . $order->order_code, 'itemprice' => $amount, 'itemquantity' => 1]], JSON_UNESCAPED_UNICODE);

        $hmacInput = "{$appId}|{$appTransId}|{$appUser}|{$amount}|{$appTime}|{$embedData}|{$item}";
        $mac = hash_hmac('sha256', $hmacInput, $key1);

        $response = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->asForm()
            ->timeout(15)
            ->post($endpoint, [
                'app_id' => $appId,
                'app_user' => $appUser,
                'app_time' => $appTime,
                'amount' => $amount,
                'app_trans_id' => $appTransId,
                'embed_data' => $embedData,
                'item' => $item,
                'description' => 'MilkyWay Cafe - Thanh toan don ' . $order->order_code,
                'bank_code' => '',
                'callback_url' => $callbackUrl,
                'mac' => $mac,
            ]);

        $body = $response->json();
        if (!$response->successful() || (int) ($body['return_code'] ?? 0) !== 1 || empty($body['order_url'])) {
            $errMsg = $body['sub_return_message'] ?? $body['return_message'] ?? 'Không thể tạo đơn ZaloPay Sandbox.';
            if ((int) ($body['sub_return_code'] ?? 0) === -401 && $appId === 2553) {
                $errMsg .= ' (App ID mẫu 2553 hiện bị ZaloPay Sandbox từ chối; hãy tạo App ID Sandbox miễn phí tại https://sbmc.zalopay.vn/ và điền vào backend/.env).';
            }
            return response()->json([
                'message' => $errMsg,
                'configured' => true,
            ], 422);
        }

        PaymentTransaction::create([
            'order_id' => $order->id,
            'provider' => 'zalopay',
            'transaction_ref' => $appTransId,
            'gateway_transaction_no' => $body['zp_trans_token'] ?? null,
            'amount' => $amount,
            'status' => 'pending',
            'payload' => $body,
        ]);

        return response()->json([
            'data' => [
                'provider' => 'zalopay',
                'configured' => true,
                'transaction_ref' => $appTransId,
                'payment_url' => $body['order_url'],
                'zp_trans_token' => $body['zp_trans_token'] ?? null,
                'amount' => $amount,
            ],
        ]);
    }

    private function syncZaloPayStatus(PaymentTransaction $tx): void
    {
        $appId = (int) config('services.zalopay.app_id');
        $key1 = (string) config('services.zalopay.key1');
        $queryEndpoint = (string) config('services.zalopay.query_endpoint');
        if ($appId <= 0 || $key1 === '' || $queryEndpoint === '') return;

        try {
            $mac = hash_hmac('sha256', "{$appId}|{$tx->transaction_ref}|{$key1}", $key1);
            $res = Http::withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
                ->asForm()
                ->timeout(8)
                ->post($queryEndpoint, [
                    'app_id' => $appId,
                    'app_trans_id' => $tx->transaction_ref,
                    'mac' => $mac,
                ]);
            $body = $res->json();
            if ($res->successful() && (int) ($body['return_code'] ?? 0) === 1) {
                $this->markPaid($tx, (string) ($body['zp_trans_id'] ?? ''), $body);
            }
        } catch (\Throwable) {
            // Bỏ qua lỗi mạng tạm thời khi polling
        }
    }

    private function renderGatewayResultHtml(string $title, bool $success, string $message): Response
    {
        $color = $success ? '#059669' : '#E11D48';
        $icon = $success ? '✓' : '✕';
        $html = "<!doctype html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>{$title}</title></head>"
            . "<body style='font-family:-apple-system,sans-serif;background:#FAF3EB;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px;'>"
            . "<div style='background:#fff;border-radius:20px;padding:28px;max-width:360px;width:100%;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,0.08);'>"
            . "<div style='width:64px;height:64px;border-radius:32px;background:{$color};color:#fff;font-size:32px;line-height:64px;margin:0 auto 14px;'>{$icon}</div>"
            . "<h2 style='margin:0 0 8px;color:#1C1917;font-size:20px;'>{$message}</h2>"
            . "<p style='margin:0;color:#57534E;font-size:14px;'>Ứng dụng đang tự động cập nhật trạng thái đơn hàng...</p>"
            . "</div></body></html>";

        return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
    }

    private function createVietQrPayment(Order $order, int $amount, string $txRef): JsonResponse
    {
        $bankId = (string) config('services.vietqr.bank_id', 'VCB');
        $accountNo = (string) config('services.vietqr.account_no', '');
        $accountName = (string) config('services.vietqr.account_name', 'MILKYWAY CAFE');
        $template = (string) config('services.vietqr.template', 'compact2');

        if ($accountNo === '') {
            return response()->json([
                'message' => 'Chưa cấu hình số tài khoản VIETQR_ACCOUNT_NO trong backend/.env.',
                'configured' => false,
            ], 422);
        }

        PaymentTransaction::create([
            'order_id' => $order->id,
            'provider' => 'vietqr',
            'transaction_ref' => $txRef,
            'amount' => $amount,
            'status' => 'pending',
        ]);

        $addInfo = urlencode($order->order_code);
        $encodedName = urlencode($accountName);
        $qrUrl = "https://img.vietqr.io/image/{$bankId}-{$accountNo}-{$template}.png?amount={$amount}&addInfo={$addInfo}&accountName={$encodedName}";

        return response()->json([
            'data' => [
                'provider' => 'vietqr',
                'configured' => true,
                'transaction_ref' => $txRef,
                'qr_url' => $qrUrl,
                'bank_id' => $bankId,
                'account_no' => $accountNo,
                'account_name' => $accountName,
                'amount' => $amount,
                'transfer_content' => $order->order_code,
                'webhook_ready' => config('services.vietqr.webhook_secret') !== '',
            ],
        ]);
    }

    private function markPaid(PaymentTransaction $tx, string $gatewayNo, array $payload): void
    {
        DB::transaction(function () use ($tx, $gatewayNo, $payload) {
            $tx->update([
                'status' => 'paid',
                'gateway_transaction_no' => $gatewayNo ?: $tx->gateway_transaction_no,
                'payload' => $payload,
                'paid_at' => now(),
            ]);

            $order = $tx->order()->lockForUpdate()->first();
            if ($order && $order->payment_status !== 'paid') {
                $order->update([
                    'payment_status' => 'paid',
                    'payment_method' => $tx->provider === 'vietqr' ? 'qr' : $tx->provider,
                ]);
            }
        });
    }

    private function extractVnpayParams(array $query): array
    {
        $filtered = [];
        foreach ($query as $key => $value) {
            if (str_starts_with((string) $key, 'vnp_')) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    private function buildVnpayQuery(array $data): string
    {
        $parts = [];
        foreach ($data as $key => $value) {
            $parts[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }
        return implode('&', $parts);
    }
}
