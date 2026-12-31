<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;

class PricingService
{
    /**
     * Tính khoảng cách Haversine (km) giữa 2 tọa độ GPS.
     */
    public static function calculateDistanceKm(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return 2.0; // Mặc định 2km nếu chưa có tọa độ
        }

        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 2);
    }

    /**
     * Tính phí giao hàng dựa trên khoảng cách, giá trị đơn hàng & cấu hình hệ thống.
     */
    public static function calculateShippingFee(float $distanceKm, float $subtotal, string $orderType = 'delivery'): float
    {
        if ($orderType === 'pickup') {
            return 0;
        }

        $freeshipThreshold = (float) Setting::getValue('freeship_min_order', 150000);
        if ($freeshipThreshold > 0 && $subtotal >= $freeshipThreshold) {
            return 0;
        }

        $baseFee = (float) Setting::getValue('shipping_base_fee', 15000);
        $baseDistance = (float) Setting::getValue('shipping_base_km', 2);
        $extraPerKm = (float) Setting::getValue('shipping_extra_per_km', 5000);

        if ($distanceKm <= $baseDistance) {
            return $baseFee;
        }

        $extraKm = ceil($distanceKm - $baseDistance);
        return $baseFee + ($extraKm * $extraPerKm);
    }

    /**
     * Tính thù lao shipper cho 1 đơn giao thành công.
     */
    public static function calculateShipperEarning(float $distanceKm, ?float $customBase = null, ?Carbon $atTime = null): array
    {
        $baseFee = $customBase ?? (float) Setting::getValue('shipper_base_fee', 15000);
        $perExtraKm = (float) Setting::getValue('shipper_extra_per_km', 3000);
        $peakBonusAmount = (float) Setting::getValue('shipper_peak_bonus', 5000);

        $distanceBonus = $distanceKm > 2 ? ceil($distanceKm - 2) * $perExtraKm : 0;

        $time = $atTime ?? now();
        $hour = (int) $time->format('H');
        $minute = (int) $time->format('i');
        $timeDecimal = $hour + ($minute / 60);

        // Giờ cao điểm: 11:00–13:00 hoặc 17:00–19:30
        $isPeak = ($timeDecimal >= 11.0 && $timeDecimal <= 13.0) || ($timeDecimal >= 17.0 && $timeDecimal <= 19.5);
        $peakBonus = $isPeak ? $peakBonusAmount : 0;

        return [
            'base_fee' => (float) $baseFee,
            'distance_bonus' => (float) $distanceBonus,
            'peak_bonus' => (float) $peakBonus,
            'total_earning' => (float) ($baseFee + $distanceBonus + $peakBonus),
        ];
    }
}
