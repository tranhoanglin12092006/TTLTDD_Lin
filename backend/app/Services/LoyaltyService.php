<?php

namespace App\Services;

use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    public static function computeTier(int $points): string
    {
        if ($points >= 700) return 'diamond';
        if ($points >= 300) return 'gold';
        if ($points >= 100) return 'silver';
        return 'bronze';
    }

    /**
     * Cộng điểm cho khách khi đơn hàng chuyển sang Hoàn thành (idempotent).
     */
    public static function awardForCompletedOrder(Order $order, ?int $actorId = null): int
    {
        if (!$order->user_id || $order->points_awarded) {
            return 0;
        }

        $vndPerPoint = max(1000, (int) Setting::getValue('loyalty_vnd_per_point', 10000));
        $points = (int) floor(((float) $order->total_amount) / $vndPerPoint);

        DB::transaction(function () use ($order, $points, $actorId) {
            $user = User::lockForUpdate()->find($order->user_id);
            if (!$user) return;

            $newPoints = max(0, $user->loyalty_points + $points);
            $newSpent = (float) $user->total_spent + (float) $order->total_amount;

            $user->update([
                'loyalty_points' => $newPoints,
                'loyalty_tier' => self::computeTier($newPoints),
                'total_spent' => $newSpent,
            ]);

            $order->update([
                'points_earned' => $points,
                'points_awarded' => true,
            ]);

            if ($points > 0) {
                LoyaltyTransaction::create([
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'points_change' => $points,
                    'type' => 'earn',
                    'reason' => "Tích điểm từ đơn hoàn thành {$order->order_code}",
                    'created_by' => $actorId,
                    'created_at' => now(),
                ]);
            }
        });

        return $points;
    }

    /**
     * Hoàn trừ lại điểm nếu đơn đã tích điểm bị hoàn tiền/hủy.
     */
    public static function reverseForRefundedOrder(Order $order, ?int $actorId = null): void
    {
        if (!$order->user_id || !$order->points_awarded || $order->points_earned <= 0) {
            return;
        }

        DB::transaction(function () use ($order, $actorId) {
            $user = User::lockForUpdate()->find($order->user_id);
            if (!$user) return;

            $deduct = (int) $order->points_earned;
            $newPoints = max(0, $user->loyalty_points - $deduct);
            $newSpent = max(0, (float) $user->total_spent - (float) $order->total_amount);

            $user->update([
                'loyalty_points' => $newPoints,
                'loyalty_tier' => self::computeTier($newPoints),
                'total_spent' => $newSpent,
            ]);

            $order->update([
                'points_awarded' => false,
            ]);

            LoyaltyTransaction::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'points_change' => -$deduct,
                'type' => 'refund',
                'reason' => "Trừ điểm do hoàn tiền/hủy đơn {$order->order_code}",
                'created_by' => $actorId,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Điều chỉnh điểm thủ công bởi Admin (có log & lý do).
     */
    public static function adjustManual(User $user, int $pointsChange, string $reason, int $adminId): User
    {
        return DB::transaction(function () use ($user, $pointsChange, $reason, $adminId) {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            $oldPoints = $locked->loyalty_points;
            $newPoints = max(0, $oldPoints + $pointsChange);

            $locked->update([
                'loyalty_points' => $newPoints,
                'loyalty_tier' => self::computeTier($newPoints),
            ]);

            LoyaltyTransaction::create([
                'user_id' => $locked->id,
                'order_id' => null,
                'points_change' => $pointsChange,
                'type' => 'adjust',
                'reason' => $reason,
                'created_by' => $adminId,
                'created_at' => now(),
            ]);

            AuditLogService::record(
                'loyalty.adjust',
                'User',
                $locked->id,
                ['loyalty_points' => $oldPoints],
                ['loyalty_points' => $newPoints, 'reason' => $reason],
                $adminId
            );

            return $locked->fresh();
        });
    }
}
