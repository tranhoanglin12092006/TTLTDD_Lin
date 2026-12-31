<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Shipper;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserExtrasController extends Controller
{
    /**
     * Đánh giá Shipper sau khi hoàn thành đơn hàng
     * POST /api/shippers/{id}/reviews
     */
    public function reviewShipper(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $shipper = Shipper::find($id);
        if (!$shipper) {
            return response()->json(['message' => 'Không tìm thấy shipper.'], 404);
        }

        $order = Order::where('id', $validated['order_id'])
            ->where('user_id', $user->id)
            ->first();
        if (!$order) {
            return response()->json(['message' => 'Không tìm thấy đơn hàng của bạn.'], 404);
        }

        $exists = DB::table('shipper_reviews')
            ->where('user_id', $user->id)
            ->where('order_id', $order->id)
            ->exists();
        if ($exists) {
            return response()->json(['message' => 'Bạn đã đánh giá shipper cho đơn hàng này rồi.'], 422);
        }

        $reviewId = DB::table('shipper_reviews')->insertGetId([
            'shipper_id' => $shipper->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $avg = DB::table('shipper_reviews')->where('shipper_id', $shipper->id)->avg('rating');
        $shipper->update(['rating' => round((float) $avg, 2)]);

        return response()->json([
            'message' => 'Đã ghi nhận đánh giá shipper.',
            'data' => [
                'id' => $reviewId,
                'rating' => $validated['rating'],
                'shipper_avg_rating' => round((float) $avg, 2),
            ],
        ], 201);
    }

    /**
     * Đổi điểm tích lũy lấy mã ưu đãi
     * POST /api/loyalty/redeem
     */
    public function redeemLoyalty(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reward_id' => 'required|string|max:50',
        ]);

        $catalog = [
            'rw-1' => ['points' => 120, 'code' => 'BREW15K', 'name' => 'Giảm 15.000đ đơn từ 60.000đ', 'type' => 'fixed', 'val' => 15000, 'min' => 60000, 'max' => 15000],
            'rw-2' => ['points' => 80, 'code' => 'FREETOPPING', 'name' => 'Miễn phí 1 phần Topping bất kỳ', 'type' => 'fixed', 'val' => 10000, 'min' => 30000, 'max' => 10000],
            'rw-3' => ['points' => 100, 'code' => 'FREEUPSIZE', 'name' => 'Nâng Size M lên L miễn phí', 'type' => 'fixed', 'val' => 6000, 'min' => 30000, 'max' => 6000],
        ];

        $reward = $catalog[$validated['reward_id']] ?? null;
        if (!$reward) {
            return response()->json(['message' => 'Gói quà đổi điểm không hợp lệ.'], 422);
        }

        $user = $request->user();
        if ((int) ($user->loyalty_points ?? 0) < $reward['points']) {
            return response()->json(['message' => 'Bạn chưa đủ điểm tích lũy để đổi ưu đãi này.'], 422);
        }

        DB::transaction(function () use ($user, $reward) {
            $user->decrement('loyalty_points', $reward['points']);
            Voucher::updateOrCreate(
                ['code' => $reward['code']],
                [
                    'name' => $reward['name'],
                    'discount_type' => $reward['type'],
                    'discount_value' => $reward['val'],
                    'min_order_amount' => $reward['min'],
                    'max_discount_amount' => $reward['max'],
                    'start_date' => now()->subDay(),
                    'end_date' => now()->addMonths(3),
                    'usage_limit' => 500,
                    'status' => true,
                ]
            );
            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'points_change' => -$reward['points'],
                'type' => 'redeem',
                'reason' => "Đổi {$reward['points']} điểm lấy mã {$reward['code']}",
                'created_by' => $user->id,
                'created_at' => now(),
            ]);
        });

        $user->refresh();

        return response()->json([
            'message' => "Đổi thành công! Mã của bạn là {$reward['code']}.",
            'data' => [
                'voucher_code' => $reward['code'],
                'remaining_points' => (int) ($user->loyalty_points ?? 0),
            ],
        ]);
    }
}
