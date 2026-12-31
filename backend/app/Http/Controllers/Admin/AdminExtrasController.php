<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminExtrasController extends Controller
{
    /**
     * Thống kê đơn hàng theo giờ cao điểm trong ngày / tuần / tháng
     * GET /api/admin/reports/peak-hours
     */
    public function peakHours(Request $request): JsonResponse
    {
        $range = $request->query('range', 'today');
        $start = match ($range) {
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            default => now()->startOfDay(),
        };

        $orders = Order::where('created_at', '>=', $start)->get(['created_at']);
        $slots = [
            '08:00' => 0,
            '10:00' => 0,
            '12:00' => 0,
            '14:00' => 0,
            '16:00' => 0,
            '19:00' => 0,
        ];

        foreach ($orders as $order) {
            $h = (int) $order->created_at->format('G');
            if ($h < 10) $slots['08:00']++;
            elseif ($h < 12) $slots['10:00']++;
            elseif ($h < 14) $slots['12:00']++;
            elseif ($h < 16) $slots['14:00']++;
            elseif ($h < 19) $slots['16:00']++;
            else $slots['19:00']++;
        }

        $data = [];
        foreach ($slots as $hour => $count) {
            $data[] = ['hour' => $hour, 'orders' => $count];
        }

        return response()->json(['data' => $data]);
    }

    /**
     * Danh sách tồn kho nguyên liệu quầy bar
     * GET /api/admin/ingredients
     */
    public function ingredients(): JsonResponse
    {
        $rows = DB::table('ingredients')->orderBy('id')->get();
        return response()->json(['data' => $rows]);
    }

    /**
     * Danh sách Banner khuyến mãi
     * GET /api/admin/banners
     */
    public function banners(): JsonResponse
    {
        $banners = Banner::orderBy('sort_order')->orderByDesc('id')->get();
        return response()->json(['data' => $banners]);
    }

    /**
     * Bật/tắt Banner khuyến mãi
     * PUT /api/admin/banners/{id}/toggle
     */
    public function toggleBanner(int $id): JsonResponse
    {
        $banner = Banner::find($id);
        if (!$banner) {
            return response()->json(['message' => 'Không tìm thấy banner.'], 404);
        }

        $banner->status = !$banner->status;
        $banner->save();

        return response()->json([
            'message' => $banner->status ? 'Đã bật banner.' : 'Đã tắt banner.',
            'data' => $banner,
        ]);
    }

    /**
     * Danh sách đánh giá khách hàng
     * GET /api/admin/reviews
     */
    public function reviews(): JsonResponse
    {
        $reviews = Review::with(['user:id,name', 'product:id,name'])
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'customer' => $r->user?->name ?? 'Khách hàng',
                    'product' => $r->product?->name ?? 'Đồ uống',
                    'rating' => (int) $r->rating,
                    'comment' => $r->comment,
                    'created_at' => $r->created_at?->format('d/m/Y H:i'),
                ];
            });

        return response()->json(['data' => $reviews]);
    }
}
