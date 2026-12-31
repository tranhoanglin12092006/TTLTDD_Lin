<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\AppNotification;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Topping;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\AuditLogService;
use App\Services\DispatchService;
use App\Services\LoyaltyService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public const VALID_TRANSITIONS = [
        'pending' => ['confirmed', 'preparing', 'cancelled'],
        'confirmed' => ['preparing', 'ready', 'cancelled'],
        'preparing' => ['ready', 'cancelled'],
        'ready' => ['waiting_shipper', 'delivering', 'completed', 'cancelled'],
        'waiting_shipper' => ['delivering', 'cancelled'],
        'delivering' => ['delivered', 'failed', 'cancelled'],
        'delivered' => ['completed'],
        'completed' => [],
        'cancelled' => [],
        'failed' => ['ready', 'cancelled'],
    ];

    public const LIFECYCLE_TO_LEGACY_STATUS = [
        'pending' => 0,
        'confirmed' => 1,
        'preparing' => 1,
        'ready' => 1,
        'waiting_shipper' => 2,
        'delivering' => 2,
        'delivered' => 3,
        'completed' => 3,
        'cancelled' => 4,
        'failed' => 4,
    ];

    /**
     * Lấy danh sách tất cả đơn hàng (cho Admin / Branch Manager / Staff).
     * GET /api/orders
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $authUser = Auth::guard('sanctum')->user() ?? Auth::user();

        $query = Order::with([
            'user', 'store', 'shipper.user', 'orderDetails.product',
            'statusHistories.actor', 'deliveryAssignments.shipper.user', 'deliveryFailure',
        ])->orderBy('id', 'desc');

        // Quản lý chi nhánh / nhân viên quầy chỉ thấy đơn chi nhánh mình
        if ($authUser && in_array($authUser->role, ['branch_manager', 'staff'], true) && $authUser->store_id) {
            $query->where('store_id', $authUser->store_id);
        } elseif ($request->filled('store_id')) {
            $query->where('store_id', $request->input('store_id'));
        }

        if ($request->filled('order_type') && in_array($request->input('order_type'), ['delivery', 'pickup'], true)) {
            $query->where('order_type', $request->input('order_type'));
        }

        if ($request->filled('lifecycle_status') && $request->input('lifecycle_status') !== 'all') {
            $query->where('lifecycle_status', $request->input('lifecycle_status'));
        }

        if ($request->has('status') && $request->input('status') !== '' && $request->input('status') !== 'all') {
            $query->where('status', (int) $request->input('status'));
        }

        if ($request->filled('payment_method') && $request->input('payment_method') !== 'all') {
            $query->where('payment_method', $request->input('payment_method'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhere('receiver_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate($perPage);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'from' => $orders->firstItem() ?? 0,
                'to' => $orders->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Đặt đơn mới (từ Mobile App hoặc tạo đơn thủ công tại quầy POS trong Admin).
     * POST /api/orders
     */
    public function store(OrderRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $user = $request->user() ?? Auth::guard('sanctum')->user() ?? Auth::user();

            $order = DB::transaction(function () use ($data, $user) {
                $totalAmount = 0;
                $details = [];
                $isManualPos = (bool) ($data['is_manual_pos'] ?? false);

                foreach ($data['items'] as $item) {
                    $product = Product::with('sizes')->whereKey($item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product || !$product->status) {
                        throw new \RuntimeException('Có sản phẩm không còn kinh doanh.');
                    }

                    if ($item['quantity'] < 1 || $product->stock < $item['quantity']) {
                        throw new \RuntimeException("Sản phẩm '{$product->name}' không đủ số lượng tồn kho.");
                    }

                    $size = strtoupper($item['size'] ?? 'M');

                    // 1. Lấy snapshot giá theo Size S/M/L nếu ProductSize có cấu hình, ngược lại dùng giá base + size_up_price
                    $productSize = $product->sizes->firstWhere('size_code', $size);
                    if ($productSize) {
                        $baseWithSize = (float) $productSize->price;
                    } else {
                        $unitPrice = ($product->sale_price !== null && $product->sale_price > 0 && $product->sale_price < $product->price)
                            ? (float) $product->sale_price
                            : (float) $product->price;
                        $sizeExtra = 0;
                        if (($product->is_customizable ?? true) && $size === 'L') {
                            $sizeExtra = (float) ($product->size_up_price ?? 6000);
                        } elseif (($product->is_customizable ?? true) && $size === 'S') {
                            $sizeExtra = -4000;
                        }
                        $baseWithSize = max(0, $unitPrice + $sizeExtra);
                    }

                    // 2. Kiểm tra giới hạn topping tối đa mỗi món & tính tiền topping
                    $toppingsInput = (!empty($item['toppings']) && is_array($item['toppings'])) ? $item['toppings'] : [];
                    $maxToppings = $product->max_toppings ?? 5;
                    if (count($toppingsInput) > $maxToppings) {
                        throw new \RuntimeException("Món '{$product->name}' chỉ được chọn tối đa {$maxToppings} topping.");
                    }

                    $toppingTotal = 0;
                    $normalizedToppings = [];
                    foreach ($toppingsInput as $top) {
                        $dbTopping = !empty($top['id'])
                            ? Topping::find($top['id'])
                            : (!empty($top['name']) ? Topping::where('name', $top['name'])->first() : null);
                        $topPrice = $dbTopping ? (float) $dbTopping->price : (float) ($top['price'] ?? 0);
                        $topName = $dbTopping ? $dbTopping->name : ($top['name'] ?? 'Topping');
                        $toppingTotal += $topPrice;
                        $normalizedToppings[] = [
                            'id' => $dbTopping?->id ?? ($top['id'] ?? null),
                            'name' => $topName,
                            'price' => $topPrice,
                        ];
                    }

                    $unitWithToppings = $baseWithSize + $toppingTotal;
                    $itemTotal = $unitWithToppings * (int) $item['quantity'];
                    $totalAmount += $itemTotal;

                    $details[] = [
                        'product_id' => $product->id,
                        'quantity' => (int) $item['quantity'],
                        'price' => $unitWithToppings,
                        'size' => ($product->is_customizable ?? true) ? $size : 'Standard',
                        'sugar_level' => ($product->is_customizable ?? true) ? ($item['sugar_level'] ?? '100%') : 'Không áp dụng',
                        'ice_level' => ($product->is_customizable ?? true) ? ($item['ice_level'] ?? '100%') : 'Không áp dụng',
                        'toppings' => $normalizedToppings,
                        'note' => $item['note'] ?? null,
                    ];

                    $product->decrement('stock', $item['quantity']);
                }

                $orderType = $data['order_type'] ?? 'delivery';
                $store = !empty($data['store_id']) ? Store::find($data['store_id']) : Store::active()->first();

                // Tính khoảng cách, kiểm tra bán kính, phí ship & thù lao shipper
                $distanceKm = (float) ($data['delivery_distance_km'] ?? 0);
                if ($orderType === 'delivery' && $distanceKm <= 0) {
                    $distanceKm = PricingService::calculateDistanceKm(
                        $store?->latitude,
                        $store?->longitude,
                        $data['customer_lat'] ?? null,
                        $data['customer_lng'] ?? null
                    );
                }

                if ($orderType === 'delivery' && $store && $store->delivery_radius_km > 0 && $distanceKm > $store->delivery_radius_km) {
                    throw new \RuntimeException("Khoảng cách {$distanceKm}km vượt quá bán kính giao hàng ({$store->delivery_radius_km}km) của chi nhánh.");
                }

                if ($orderType === 'delivery') {
                    $minDeliveryOrder = (float) Setting::getValue('min_delivery_order', 40000);
                    if (!$isManualPos && $totalAmount < $minDeliveryOrder) {
                        throw new \RuntimeException('Đơn giao hàng tối thiểu từ ' . number_format($minDeliveryOrder, 0, ',', '.') . 'đ.');
                    }
                }

                $shippingFee = $orderType === 'pickup'
                    ? 0
                    : (isset($data['shipping_fee']) && $data['shipping_fee'] !== '' ? (float) $data['shipping_fee'] : PricingService::calculateShippingFee($distanceKm, $totalAmount, $orderType));

                $earningCalc = $orderType === 'delivery'
                    ? PricingService::calculateShipperEarning($distanceKm)
                    : ['total_earning' => 0];

                $address = $data['address'] ?? '';
                if ($orderType === 'pickup' && empty($address)) {
                    $address = $store ? ('Nhận tại quầy: ' . $store->name . ' - ' . $store->address) : 'Nhận trực tiếp tại quầy';
                } elseif (empty($address)) {
                    $address = 'Nhận trực tiếp tại quầy';
                }

                // Kiểm tra & tính toán Voucher phía server
                $discountAmount = 0;
                $voucher = null;
                $voucherCode = !empty($data['voucher_code']) ? strtoupper(trim($data['voucher_code'])) : null;

                if ($voucherCode) {
                    $voucher = Voucher::where('code', $voucherCode)->lockForUpdate()->first();
                    if (!$voucher || !$voucher->status) {
                        throw new \RuntimeException('Mã giảm giá không hợp lệ hoặc đã bị khóa.');
                    }
                    if ($voucher->start_date && now()->lt($voucher->start_date)) {
                        throw new \RuntimeException('Mã giảm giá chưa đến thời gian áp dụng.');
                    }
                    if ($voucher->end_date && now()->gt($voucher->end_date)) {
                        throw new \RuntimeException('Mã giảm giá đã hết hạn sử dụng.');
                    }
                    if ($voucher->used_count >= $voucher->usage_limit) {
                        throw new \RuntimeException('Mã giảm giá đã hết lượt sử dụng.');
                    }
                    if ($totalAmount < (float) $voucher->min_order_amount) {
                        throw new \RuntimeException('Đơn hàng chưa đạt giá trị tối thiểu để áp dụng voucher.');
                    }

                    if ($voucher->discount_type === 'percent') {
                        $discountAmount = ($totalAmount * (float) $voucher->discount_value) / 100;
                        if ($voucher->max_discount_amount && $discountAmount > (float) $voucher->max_discount_amount) {
                            $discountAmount = (float) $voucher->max_discount_amount;
                        }
                    } else {
                        $discountAmount = min($totalAmount, (float) $voucher->discount_value);
                    }

                    $voucher->increment('used_count');
                }

                $finalAmount = max(0, $totalAmount + $shippingFee - $discountAmount);
                $isOnlinePay = !in_array(strtolower($data['payment_method']), ['cod', 'cash'], true);
                $autoDispatchNow = $orderType === 'delivery' && ($data['auto_dispatch_now'] ?? $isManualPos);
                $initialLifecycle = $autoDispatchNow ? 'ready' : ($isManualPos ? 'confirmed' : 'pending');
                $initialLegacyStatus = $isManualPos ? 1 : 0;
                $onlineTimeout = (int) Setting::getValue('online_payment_timeout_minutes', 15);

                // Nếu đơn giao hàng chưa có tọa độ từ GPS khách, tự suy tọa độ thực tế quanh chi nhánh TP.HCM để hiển thị chuẩn trên Live Map
                $custLat = $data['customer_lat'] ?? null;
                $custLng = $data['customer_lng'] ?? null;
                if ($orderType === 'delivery' && (!$custLat || !$custLng)) {
                    $baseLat = (float) ($store?->latitude ?: 10.7769);
                    $baseLng = (float) ($store?->longitude ?: 106.7009);
                    $custLat = round($baseLat + (mt_rand(-140, 140) / 10000), 6);
                    $custLng = round($baseLng + (mt_rand(-140, 140) / 10000), 6);
                    if ($distanceKm <= 0) {
                        $distanceKm = PricingService::calculateDistanceKm($baseLat, $baseLng, $custLat, $custLng);
                        $shippingFee = PricingService::calculateShippingFee($distanceKm, $totalAmount, $orderType);
                        $earningCalc = PricingService::calculateShipperEarning($distanceKm);
                        $finalAmount = max(0, $totalAmount + $shippingFee - $discountAmount);
                    }
                }

                $order = Order::create([
                    'user_id' => $isManualPos ? null : $user?->id,
                    'store_id' => $store?->id,
                    'order_code' => 'ORD' . date('Ymd') . strtoupper(Str::random(6)),
                    'receiver_name' => $data['receiver_name'],
                    'phone' => $data['phone'],
                    'address' => $address,
                    'customer_lat' => $custLat,
                    'customer_lng' => $custLng,
                    'payment_method' => $data['payment_method'],
                    'payment_status' => $isManualPos ? 'paid' : 'unpaid',
                    'payment_expired_at' => (!$isManualPos && $isOnlinePay) ? now()->addMinutes($onlineTimeout) : null,
                    'order_type' => $orderType,
                    'is_manual_pos' => $isManualPos,
                    'voucher_code' => $voucherCode,
                    'discount_amount' => $discountAmount,
                    'shipping_fee' => $shippingFee,
                    'delivery_distance_km' => $distanceKm,
                    'shipper_earning' => $earningCalc['total_earning'],
                    'total_amount' => $finalAmount,
                    'note' => $data['note'] ?? null,
                    'status' => $initialLegacyStatus,
                    'lifecycle_status' => $initialLifecycle,
                    'ready_at' => $autoDispatchNow ? now() : null,
                ]);

                foreach ($details as $detail) {
                    $order->orderDetails()->create($detail);
                }

                if ($voucher) {
                    VoucherUsage::create([
                        'voucher_id' => $voucher->id,
                        'user_id' => $order->user_id,
                        'order_id' => $order->id,
                        'discount_amount' => $discountAmount,
                        'used_at' => now(),
                    ]);
                }

                Payment::create([
                    'order_id' => $order->id,
                    'method' => $data['payment_method'],
                    'amount' => $finalAmount,
                    'status' => $isManualPos ? 'paid' : 'pending',
                    'paid_at' => $isManualPos ? now() : null,
                ]);

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'changed_by' => $user?->id,
                    'from_status' => null,
                    'to_status' => $initialLifecycle,
                    'note' => $isManualPos ? 'Tạo đơn thủ công tại quầy POS' : 'Khách hàng đặt đơn mới',
                    'created_at' => now(),
                ]);

                return $order;
            });

            $dispatchedShipperName = null;
            if ($order->order_type === 'delivery' && !$order->shipper_id) {
                $randomShipper = \App\Models\Shipper::with('user')
                    ->where('work_status', 'idle')
                    ->inRandomOrder()
                    ->first()
                    ?? \App\Models\Shipper::with('user')->where('work_status', '!=', 'offline')->inRandomOrder()->first()
                    ?? \App\Models\Shipper::with('user')->inRandomOrder()->first();

                if ($randomShipper) {
                    $order->update([
                        'shipper_id' => $randomShipper->id,
                        'lifecycle_status' => 'waiting_shipper',
                        'status' => 1,
                        'ready_at' => now(),
                    ]);
                    \App\Models\DeliveryAssignment::create([
                        'order_id' => $order->id,
                        'shipper_id' => $randomShipper->id,
                        'assigned_by' => $user?->id,
                        'assign_type' => 'auto',
                        'status' => 'accepted',
                        'accepted_at' => now(),
                    ]);
                    OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'changed_by' => $user?->id,
                        'from_status' => 'pending',
                        'to_status' => 'waiting_shipper',
                        'note' => 'Tự động phân đơn ngẫu nhiên cho Shipper ' . ($randomShipper->user?->name ?? ''),
                        'created_at' => now(),
                    ]);
                    if ($randomShipper->user_id) {
                        AppNotification::create([
                            'user_id' => $randomShipper->user_id,
                            'title' => "Đơn mới {$order->order_code}",
                            'body' => "Bạn được phân ngẫu nhiên đơn giao tới: {$order->address}",
                            'type' => 'order',
                            'data' => ['order_id' => $order->id],
                        ]);
                    }
                    $dispatchedShipperName = $randomShipper->user?->name;
                }
            } elseif ($order->lifecycle_status === 'ready' && $order->order_type === 'delivery') {
                $assignment = DispatchService::dispatchAuto($order, $user?->id);
                $dispatchedShipperName = $assignment?->shipper?->user?->name;
            }

            $order->load(['user', 'store', 'shipper.user', 'orderDetails.product', 'statusHistories.actor', 'deliveryAssignments.shipper.user']);

            $msg = $dispatchedShipperName
                ? "Đặt đơn thành công & đã phân ngẫu nhiên cho Shipper {$dispatchedShipperName}!"
                : 'Đặt hàng thành công.';

            return response()->json([
                'message' => $msg,
                'data' => new OrderResource($order),
            ], 201);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Đặt hàng thất bại.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Chuyển trạng thái theo đúng vòng đời 10 bước & ghi OrderStatusHistory.
     * PATCH /api/orders/{id}/lifecycle
     */
    public function transitionLifecycle(Request $request, $id): JsonResponse
    {
        $request->validate([
            'lifecycle_status' => 'required|in:pending,confirmed,preparing,ready,waiting_shipper,delivering,delivered,completed,cancelled,failed',
            'reason' => 'nullable|string|max:500',
        ]);

        $toStatus = $request->input('lifecycle_status');
        $reason = $request->input('reason');
        $actorId = Auth::guard('sanctum')->id() ?? Auth::id();

        try {
            $order = DB::transaction(function () use ($id, $toStatus, $reason, $actorId) {
                $locked = Order::with('orderDetails')->lockForUpdate()->findOrFail($id);
                $fromStatus = $locked->lifecycle_status ?? 'pending';

                if ($fromStatus === $toStatus) {
                    return $locked;
                }

                $allowed = self::VALID_TRANSITIONS[$fromStatus] ?? [];
                if (!in_array($toStatus, $allowed, true)) {
                    throw new \RuntimeException("Không thể chuyển từ '{$fromStatus}' sang '{$toStatus}'.");
                }

                if ($toStatus === 'cancelled' && empty($reason)) {
                    throw new \RuntimeException('Vui lòng nhập lý do hủy/từ chối đơn hàng.');
                }

                $updates = [
                    'lifecycle_status' => $toStatus,
                    'status' => self::LIFECYCLE_TO_LEGACY_STATUS[$toStatus] ?? $locked->status,
                ];

                if ($toStatus === 'ready') {
                    $updates['ready_at'] = now();
                    if ($locked->order_type === 'delivery' && $locked->shipper_id) {
                        $updates['lifecycle_status'] = 'waiting_shipper';
                    }
                }
                if ($toStatus === 'completed') {
                    $updates['payment_status'] = 'paid';
                }
                if ($toStatus === 'cancelled') {
                    $updates['cancel_reason'] = $reason;
                    if (!in_array($fromStatus, ['cancelled', 'failed'], true)) {
                        foreach ($locked->orderDetails as $detail) {
                            Product::whereKey($detail->product_id)->increment('stock', $detail->quantity);
                        }
                        if ($locked->voucher_code) {
                            Voucher::where('code', $locked->voucher_code)->where('used_count', '>', 0)->decrement('used_count');
                        }
                    }
                    if ($locked->shipper_id && $locked->shipper) {
                        AppNotification::create([
                            'user_id' => $locked->shipper->user_id,
                            'title' => "Đơn {$locked->order_code} đã bị hủy",
                            'body' => "Lý do: {$reason}",
                            'type' => 'order',
                            'data' => ['order_id' => $locked->id],
                        ]);
                    }
                    if ($locked->points_awarded) {
                        LoyaltyService::reverseForRefundedOrder($locked, $actorId);
                    }
                }

                $locked->update($updates);

                OrderStatusHistory::create([
                    'order_id' => $locked->id,
                    'changed_by' => $actorId,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'note' => $reason ?: "Chuyển trạng thái sang {$toStatus}",
                    'created_at' => now(),
                ]);

                AuditLogService::record('order.lifecycle', 'Order', $locked->id, ['lifecycle_status' => $fromStatus], ['lifecycle_status' => $toStatus, 'reason' => $reason], $actorId);

                return $locked;
            });

            // Tự động điều phối nếu đơn giao hàng chuyển sang "ready" và cấu hình dispatch_mode = auto
            if ($toStatus === 'ready' && $order->order_type === 'delivery' && Setting::getValue('dispatch_mode', 'manual') === 'auto') {
                DispatchService::dispatchAuto($order, $actorId);
            }

            // Cộng điểm khi hoàn thành đơn
            if ($toStatus === 'completed') {
                LoyaltyService::awardForCompletedOrder($order, $actorId);
            }

            return response()->json([
                'message' => 'Cập nhật trạng thái đơn hàng thành công.',
                'data' => new OrderResource($order->fresh(['user', 'store', 'shipper.user', 'orderDetails.product', 'statusHistories.actor'])),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Hoàn tiền đơn hàng.
     * POST /api/orders/{id}/refund
     */
    public function refund(Request $request, $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $order = Order::findOrFail($id);
        $actorId = Auth::guard('sanctum')->id() ?? Auth::id();

        $order->update([
            'payment_status' => 'refunded',
            'lifecycle_status' => 'cancelled',
            'status' => 4,
            'cancel_reason' => 'Hoàn tiền: ' . $request->input('reason'),
        ]);

        Payment::where('order_id', $order->id)->update(['status' => 'refunded']);
        LoyaltyService::reverseForRefundedOrder($order, $actorId);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'changed_by' => $actorId,
            'from_status' => $order->lifecycle_status,
            'to_status' => 'cancelled',
            'note' => 'Hoàn tiền: ' . $request->input('reason'),
            'created_at' => now(),
        ]);

        AuditLogService::record('order.refund', 'Order', $order->id, null, ['reason' => $request->input('reason')], $actorId);
        return response()->json(['message' => 'Đã ghi nhận hoàn tiền & trừ điểm tích lũy (nếu có).']);
    }

    public function myOrders(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Vui lòng đăng nhập.'], 401);
        }

        $query = Order::with(['store', 'shipper.user', 'orderDetails.product', 'statusHistories'])
            ->where('user_id', $user->id)
            ->orderBy('id', 'desc');

        if ($request->boolean('all') || $request->input('per_page') === 'all') {
            return response()->json(['data' => OrderResource::collection($query->get())]);
        }

        $perPage = max(1, min((int) $request->input('per_page', 10), 100));
        $orders = $query->paginate($perPage);

        return response()->json([
            'data' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show($id): JsonResponse
    {
        $order = Order::with(['user', 'store', 'shipper.user', 'orderDetails.product', 'statusHistories.actor', 'deliveryAssignments.shipper.user', 'deliveryFailure'])->findOrFail($id);
        return response()->json(['data' => new OrderResource($order)]);
    }

    public function update(OrderRequest $request, $id): JsonResponse
    {
        $order = Order::findOrFail($id);
        if ((int) $order->status === 4) {
            return response()->json(['message' => 'Đơn hàng đã bị hủy, không thể cập nhật.'], 422);
        }
        $order->update($request->validated());
        return response()->json([
            'message' => 'Cập nhật đơn hàng thành công.',
            'data' => new OrderResource($order->load(['user', 'store', 'orderDetails.product'])),
        ]);
    }

    /**
     * Tương thích endpoint cũ PATCH /api/orders/{id}/status (0..4) + đồng bộ lifecycle_status & history.
     */
    public function updateStatus(Request $request, $id): JsonResponse
    {
        $request->validate(['status' => 'required|integer|in:0,1,2,3,4']);
        $newStatus = (int) $request->input('status');
        $map = [0 => 'pending', 1 => 'preparing', 2 => 'delivering', 3 => 'completed', 4 => 'cancelled'];
        $toLifecycle = $map[$newStatus] ?? 'pending';

        $order = Order::findOrFail($id);
        $prevLifecycle = $order->lifecycle_status ?? 'pending';
        $actorId = Auth::guard('sanctum')->id() ?? Auth::id();

        if ($newStatus === 4 && (int) $order->status !== 4) {
            foreach ($order->orderDetails as $detail) {
                Product::whereKey($detail->product_id)->increment('stock', $detail->quantity);
            }
            if ($order->voucher_code) {
                Voucher::where('code', $order->voucher_code)->where('used_count', '>', 0)->decrement('used_count');
            }
        }

        $order->update([
            'status' => $newStatus,
            'lifecycle_status' => $toLifecycle,
            'payment_status' => $newStatus === 3 ? 'paid' : $order->payment_status,
        ]);

        if ($newStatus === 3) {
            LoyaltyService::awardForCompletedOrder($order, $actorId);
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'changed_by' => $actorId,
            'from_status' => $prevLifecycle,
            'to_status' => $toLifecycle,
            'note' => 'Cập nhật nhanh trạng thái đơn',
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => 'Cập nhật trạng thái đơn hàng thành công.',
            'data' => new OrderResource($order->load(['user', 'store', 'shipper.user', 'orderDetails.product', 'statusHistories.actor'])),
        ]);
    }

    public function cancel($id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Vui lòng đăng nhập.'], 401);
        }

        try {
            DB::transaction(function () use ($id, $user) {
                $order = Order::where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
                if ((int) $order->status !== 0) {
                    throw new \RuntimeException('Chỉ có thể hủy đơn hàng khi đang ở trạng thái chờ xử lý.');
                }
                foreach ($order->orderDetails as $detail) {
                    Product::whereKey($detail->product_id)->increment('stock', $detail->quantity);
                }
                if ($order->voucher_code) {
                    Voucher::where('code', $order->voucher_code)->where('used_count', '>', 0)->decrement('used_count');
                }
                $order->update(['status' => 4, 'lifecycle_status' => 'cancelled', 'cancel_reason' => 'Khách tự hủy']);
            });
            return response()->json(['message' => 'Hủy đơn hàng thành công.']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy($id): JsonResponse
    {
        $order = Order::findOrFail($id);
        $order->delete();
        return response()->json(['message' => 'Xóa đơn hàng thành công.']);
    }
}
