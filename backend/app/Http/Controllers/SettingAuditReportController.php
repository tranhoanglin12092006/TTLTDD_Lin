<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CodSettlement;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shipper;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingAuditReportController extends Controller
{
    public function getSettings(): JsonResponse
    {
        return response()->json(['data' => Setting::orderBy('group')->orderBy('id')->get()]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $items = $request->input('settings', []);
        foreach ($items as $key => $value) {
            if (is_array($value) && isset($value['key'])) {
                Setting::updateOrCreate(['key' => $value['key']], ['value' => (string) ($value['value'] ?? '')]);
            } else {
                Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }
        }

        AuditLogService::record('settings.update', 'Setting', null, null, $items);
        return response()->json(['message' => 'Đã lưu cấu hình hệ thống.', 'data' => Setting::all()]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('per_page', 15), 100));
        $query = AuditLog::with('user')->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('action', 'like', "%{$s}%")
                  ->orWhere('target_type', 'like', "%{$s}%");
            });
        }

        $rows = $query->paginate($perPage);
        return response()->json([
            'data' => $rows->items(),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
                'from' => $rows->firstItem() ?? 0,
                'to' => $rows->lastItem() ?? 0,
            ],
        ]);
    }

    /**
     * Báo cáo tổng hợp: doanh thu theo chi nhánh, danh mục, giờ cao điểm, khuyến mãi & giao hàng shipper.
     * GET /api/reports/overview
     */
    public function reports(Request $request): JsonResponse
    {
        $from = $request->filled('date_from') ? Carbon::parse($request->input('date_from'))->startOfDay() : now()->subDays(30)->startOfDay();
        $to = $request->filled('date_to') ? Carbon::parse($request->input('date_to'))->endOfDay() : now()->endOfDay();
        $storeId = $request->input('store_id');

        $baseOrders = Order::whereBetween('created_at', [$from, $to]);
        if ($storeId) $baseOrders->where('store_id', $storeId);

        $totalOrders = (clone $baseOrders)->count();
        $cancelledCount = (clone $baseOrders)->whereIn('lifecycle_status', ['cancelled', 'failed'])->count();
        $revenue = (clone $baseOrders)->whereNotIn('lifecycle_status', ['cancelled', 'failed'])->sum('total_amount');
        $avgOrderValue = $totalOrders > $cancelledCount ? round($revenue / max(1, $totalOrders - $cancelledCount), 0) : 0;

        // Doanh thu theo chi nhánh
        $byBranch = Order::select('store_id', DB::raw('COUNT(*) as orders_count'), DB::raw('SUM(total_amount) as revenue'))
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('lifecycle_status', ['cancelled', 'failed'])
            ->groupBy('store_id')
            ->with('store')
            ->get()
            ->map(fn($r) => [
                'store_name' => $r->store?->name ?? 'Chưa gán chi nhánh',
                'orders_count' => (int) $r->orders_count,
                'revenue' => (float) $r->revenue,
            ]);

        // Doanh thu theo danh mục
        $byCategory = OrderDetail::join('products', 'order_details.product_id', '=', 'products.id')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.lifecycle_status', ['cancelled', 'failed'])
            ->select('categories.name as category_name', DB::raw('SUM(order_details.quantity) as cups'), DB::raw('SUM(order_details.quantity * order_details.price) as revenue'))
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('revenue')
            ->get();

        // Báo cáo giao hàng Shipper
        $shipperReport = Shipper::with(['user', 'store'])
            ->withCount(['orders as delivered_count' => fn($q) => $q->whereBetween('created_at', [$from, $to])->whereIn('lifecycle_status', ['delivered', 'completed'])])
            ->withCount(['orders as failed_count' => fn($q) => $q->whereBetween('created_at', [$from, $to])->where('lifecycle_status', 'failed')])
            ->withSum(['earnings as total_earning' => fn($q) => $q->whereBetween('created_at', [$from, $to])], 'total_earning')
            ->withSum('codSettlements as cod_due', 'balance_due')
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'name' => $s->user?->name ?? 'Shipper #' . $s->id,
                'phone' => $s->user?->phone,
                'store' => $s->store?->name,
                'work_status' => $s->work_status,
                'delivered_count' => (int) $s->delivered_count,
                'failed_count' => (int) $s->failed_count,
                'rating_avg' => (float) $s->rating_avg,
                'total_earning' => (float) ($s->total_earning ?? 0),
                'cod_due' => (float) ($s->cod_due ?? 0),
            ]);

        // Báo cáo Voucher
        $voucherStats = [
            'total_usages' => VoucherUsage::whereBetween('used_at', [$from, $to])->count(),
            'total_discount_given' => (float) VoucherUsage::whereBetween('used_at', [$from, $to])->sum('discount_amount'),
            'top_vouchers' => Voucher::orderByDesc('used_count')->limit(5)->get(),
        ];

        return response()->json([
            'summary' => [
                'total_orders' => $totalOrders,
                'cancelled_rate' => $totalOrders > 0 ? round(($cancelledCount / $totalOrders) * 100, 1) : 0,
                'total_revenue' => (float) $revenue,
                'avg_order_value' => (float) $avgOrderValue,
            ],
            'by_branch' => $byBranch,
            'by_category' => $byCategory,
            'shipper_report' => $shipperReport,
            'voucher_report' => $voucherStats,
        ]);
    }

    /**
     * Xuất Excel CSV (UTF-8 BOM mở chuẩn trên Microsoft Excel).
     * GET /api/reports/export?type=orders|products|shippers
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $type = $request->input('type', 'orders');
        $filename = "brew_atelier_{$type}_" . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM cho tiếng Việt chuẩn Excel
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($type === 'products') {
                fputcsv($out, ['ID', 'Tên sản phẩm', 'Slug', 'Danh mục', 'Thương hiệu', 'Giá niêm yết', 'Giá KM', 'Tồn kho', 'Trạng thái']);
                foreach (Product::with(['category', 'brand'])->orderBy('id')->get() as $p) {
                    fputcsv($out, [$p->id, $p->name, $p->slug, $p->category?->name, $p->brand?->name, $p->price, $p->sale_price, $p->stock, $p->status ? 'Mở bán' : 'Ẩn']);
                }
            } elseif ($type === 'shippers') {
                fputcsv($out, ['ID', 'Họ tên', 'SĐT', 'Chi nhánh', 'Biển số', 'Trạng thái', 'Số đơn giao', 'COD còn nợ']);
                foreach (Shipper::with(['user', 'store'])->withSum('codSettlements as cod_due', 'balance_due')->get() as $s) {
                    fputcsv($out, [$s->id, $s->user?->name, $s->user?->phone, $s->store?->name, $s->license_plate, $s->work_status, $s->total_deliveries, $s->cod_due ?? 0]);
                }
            } else {
                fputcsv($out, ['Mã đơn', 'Khách hàng', 'SĐT', 'Chi nhánh', 'Hình thức', 'Trạng thái', 'Thanh toán', 'Tổng tiền', 'Ngày đặt']);
                foreach (Order::with('store')->orderBy('id', 'desc')->get() as $o) {
                    fputcsv($out, [$o->order_code, $o->receiver_name, $o->phone, $o->store?->name, $o->order_type, $o->lifecycle_status, $o->payment_method, $o->total_amount, $o->created_at]);
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
