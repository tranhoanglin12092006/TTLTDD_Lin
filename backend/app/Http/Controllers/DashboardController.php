<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderResource;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use App\Models\Topping;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Lấy dữ liệu thống kê tổng quan & biểu đồ phân tích cho trang Admin Dashboard.
     * GET /api/dashboard/stats
     */
    public function stats(): JsonResponse
    {
        $totalProducts = Product::count();
        $totalCategories = Category::count();
        $totalBrands = Brand::count();
        $totalOrders = Order::count();
        $totalUsers = User::count();
        $totalToppings = Topping::count();
        $totalVouchers = Voucher::count();
        $totalStores = Store::count();
        $totalBanners = Banner::count();
        $totalReviews = Review::count();
        $avgRating = round((float) (Review::where('status', true)->avg('rating') ?? 5.0), 1);

        // Tổng doanh thu của các đơn hàng (ngoại trừ đơn đã hủy - status = 4)
        $totalRevenue = Order::where('status', '!=', 4)->sum('total_amount');

        // Tổng số ly đã bán
        $totalCupsSold = OrderDetail::whereHas('order', fn($q) => $q->where('status', '!=', 4))->sum('quantity');

        // Đơn hàng gần đây
        $recentOrders = Order::with(['user', 'store', 'orderDetails.product'])
            ->orderBy('id', 'desc')
            ->limit(6)
            ->get();

        // Thống kê đơn hàng theo trạng thái
        $ordersPending = Order::where('status', 0)->count();
        $ordersProcessing = Order::where('status', 1)->count();
        $ordersShipping = Order::where('status', 2)->count();
        $ordersCompleted = Order::where('status', 3)->count();
        $ordersCancelled = Order::where('status', 4)->count();

        // Doanh thu 7 ngày gần nhất cho biểu đồ Area/Spline Chart
        $revenue7Days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dayRevenue = Order::whereDate('created_at', $date)
                ->where('status', '!=', 4)
                ->sum('total_amount');
            $dayOrders = Order::whereDate('created_at', $date)->count();

            $revenue7Days[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('d/m'),
                'day_name' => $date->locale('vi')->isoFormat('dd'),
                'revenue' => (float) $dayRevenue,
                'orders' => (int) $dayOrders,
            ];
        }

        // Top 5 đồ uống bán chạy nhất
        $topProducts = OrderDetail::select(
                'product_id',
                DB::raw('SUM(quantity) as total_sold'),
                DB::raw('SUM(quantity * price) as total_revenue')
            )
            ->whereHas('order', fn($q) => $q->where('status', '!=', 4))
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->with('product.category')
            ->get()
            ->filter(fn($row) => $row->product !== null)
            ->map(fn($row) => [
                'id' => $row->product->id,
                'name' => $row->product->name,
                'category' => $row->product->category?->name ?? 'Đồ uống',
                'image_url' => $row->product->image_url,
                'total_sold' => (int) $row->total_sold,
                'total_revenue' => (float) $row->total_revenue,
            ])
            ->values();

        return response()->json([
            'stats' => [
                'total_products' => $totalProducts,
                'total_categories' => $totalCategories,
                'total_brands' => $totalBrands,
                'total_orders' => $totalOrders,
                'total_revenue' => (float) $totalRevenue,
                'total_cups_sold' => (int) $totalCupsSold,
                'total_users' => $totalUsers,
                'total_toppings' => $totalToppings,
                'total_vouchers' => $totalVouchers,
                'total_stores' => $totalStores,
                'total_banners' => $totalBanners,
                'total_reviews' => $totalReviews,
                'average_rating' => $avgRating,
                'orders_by_status' => [
                    'pending' => $ordersPending,
                    'processing' => $ordersProcessing,
                    'shipping' => $ordersShipping,
                    'completed' => $ordersCompleted,
                    'cancelled' => $ordersCancelled,
                ],
                'trash_counts' => [
                    'products' => Product::onlyTrashed()->count(),
                    'categories' => Category::onlyTrashed()->count(),
                    'brands' => Brand::onlyTrashed()->count(),
                    'users' => User::onlyTrashed()->count(),
                    'stores' => Store::onlyTrashed()->count(),
                ],
            ],
            'revenue_7_days' => $revenue7Days,
            'top_products' => $topProducts,
            'recent_orders' => OrderResource::collection($recentOrders),
        ]);
    }
}
