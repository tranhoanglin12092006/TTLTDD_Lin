<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BranchProductStock;
use App\Models\BranchToppingStock;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CodSettlement;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryFailure;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Shipper;
use App\Models\ShipperEarning;
use App\Models\StaffProfile;
use App\Models\Store;
use App\Models\Topping;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FullFbDispatchSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $rolesData = [
            ['slug' => 'admin', 'name' => 'Quản trị viên (Super Admin)', 'description' => 'Toàn quyền hệ thống', 'permissions' => ['*']],
            ['slug' => 'branch_manager', 'name' => 'Quản lý chi nhánh', 'description' => 'Quản lý đơn và dữ liệu chi nhánh mình', 'permissions' => ['branch.*']],
            ['slug' => 'staff', 'name' => 'Nhân viên quầy / Pha chế', 'description' => 'Xử lý đơn hàng, bật tắt món', 'permissions' => ['orders.manage', 'stock.toggle']],
            ['slug' => 'shipper', 'name' => 'Shipper giao hàng', 'description' => 'Nhận đơn, cập nhật trạng thái giao, xem thu nhập & COD', 'permissions' => ['shipper.*']],
            ['slug' => 'member', 'name' => 'Khách hàng thành viên', 'description' => 'Đặt đồ uống & tích điểm', 'permissions' => ['customer.*']],
        ];
        foreach ($rolesData as $r) {
            Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // 2. Settings
        $settings = [
            ['key' => 'shop_name', 'value' => 'Brew Atelier Coffee & Milk Tea', 'group' => 'general', 'label' => 'Tên thương hiệu'],
            ['key' => 'dispatch_mode', 'value' => 'auto', 'group' => 'dispatch', 'label' => 'Chế độ điều phối (auto/manual)'],
            ['key' => 'dispatch_offer_timeout_seconds', 'value' => '60', 'group' => 'dispatch', 'label' => 'Thời gian shipper nhận đơn (giây)'],
            ['key' => 'late_order_minutes', 'value' => '25', 'group' => 'dispatch', 'label' => 'Cảnh báo đơn trễ (phút)'],
            ['key' => 'shipper_max_concurrent_orders', 'value' => '3', 'group' => 'dispatch', 'label' => 'Số đơn shipper giữ tối đa'],
            ['key' => 'shipping_base_fee', 'value' => '15000', 'group' => 'shipping', 'label' => 'Phí ship chặng đầu (VNĐ)'],
            ['key' => 'shipping_base_km', 'value' => '2', 'group' => 'shipping', 'label' => 'Số km chặng đầu'],
            ['key' => 'shipping_extra_per_km', 'value' => '5000', 'group' => 'shipping', 'label' => 'Phụ thu mỗi km tiếp theo (VNĐ)'],
            ['key' => 'freeship_min_order', 'value' => '150000', 'group' => 'shipping', 'label' => 'Miễn phí ship cho đơn từ (VNĐ)'],
            ['key' => 'min_delivery_order', 'value' => '40000', 'group' => 'shipping', 'label' => 'Giá trị đơn giao hàng tối thiểu (VNĐ)'],
            ['key' => 'shipper_base_fee', 'value' => '15000', 'group' => 'shipper', 'label' => 'Thù lao cơ bản shipper mỗi đơn (VNĐ)'],
            ['key' => 'shipper_extra_per_km', 'value' => '3000', 'group' => 'shipper', 'label' => 'Thưởng km vượt mốc 2km (VNĐ)'],
            ['key' => 'shipper_peak_bonus', 'value' => '5000', 'group' => 'shipper', 'label' => 'Thưởng giờ cao điểm (VNĐ)'],
            ['key' => 'loyalty_vnd_per_point', 'value' => '10000', 'group' => 'loyalty', 'label' => 'Số tiền VNĐ quy đổi 1 điểm'],
            ['key' => 'online_payment_timeout_minutes', 'value' => '15', 'group' => 'payment', 'label' => 'Tự hủy đơn online chưa thanh toán (phút)'],
        ];
        foreach ($settings as $st) {
            Setting::updateOrCreate(['key' => $st['key']], $st);
        }

        // 3. Stores (3 chi nhánh kèm tọa độ & bán kính giao hàng)
        $openingHours = [
            'mon' => '07:00-22:30', 'tue' => '07:00-22:30', 'wed' => '07:00-22:30',
            'thu' => '07:00-22:30', 'fri' => '07:00-23:00', 'sat' => '07:00-23:00', 'sun' => '07:00-23:00',
        ];
        $store1 = Store::updateOrCreate(['name' => 'Brew Atelier Flagship Nguyễn Huệ'], [
            'address' => '68 Nguyễn Huệ, Bến Nghé, Quận 1, TP.HCM',
            'latitude' => 10.7745, 'longitude' => 106.7032, 'delivery_radius_km' => 6.0,
            'phone' => '028 3822 8899', 'open_time' => '07:00', 'close_time' => '23:00',
            'opening_hours' => $openingHours, 'status' => true,
        ]);
        $store2 = Store::updateOrCreate(['name' => 'Brew Atelier Thảo Điền'], [
            'address' => '25 Xuân Thủy, Thảo Điền, TP. Thủ Đức',
            'latitude' => 10.8038, 'longitude' => 106.7336, 'delivery_radius_km' => 7.0,
            'phone' => '028 3744 6677', 'open_time' => '07:30', 'close_time' => '22:30',
            'opening_hours' => $openingHours, 'status' => true,
        ]);
        $store3 = Store::updateOrCreate(['name' => 'Brew Atelier Võ Văn Tần'], [
            'address' => '142 Võ Văn Tần, Phường 6, Quận 3, TP.HCM',
            'latitude' => 10.7758, 'longitude' => 106.6882, 'delivery_radius_km' => 5.5,
            'phone' => '028 3930 5544', 'open_time' => '07:00', 'close_time' => '22:00',
            'opening_hours' => $openingHours, 'status' => true,
        ]);
        $stores = [$store1, $store2, $store3];

        // 4. Demo Accounts (Admin, Branch Manager, Staff)
        $adminRole = Role::where('slug', 'admin')->first();
        $managerRole = Role::where('slug', 'branch_manager')->first();
        $staffRole = Role::where('slug', 'staff')->first();
        $shipperRole = Role::where('slug', 'shipper')->first();
        $memberRole = Role::where('slug', 'member')->first();

        $admin = User::updateOrCreate(['email' => 'admin@gmail.com'], [
            'name' => 'Quản Trị Viên (Super Admin)',
            'phone' => '0901234567',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'role_id' => $adminRole?->id,
            'status' => true,
        ]);

        $managerQ1 = User::updateOrCreate(['email' => 'manager.q1@gmail.com'], [
            'name' => 'Lê Gia Bảo (Quản lý Q1)',
            'phone' => '0902000001',
            'password' => Hash::make('123456'),
            'role' => 'branch_manager',
            'role_id' => $managerRole?->id,
            'store_id' => $store1->id,
            'status' => true,
        ]);
        StaffProfile::updateOrCreate(['user_id' => $managerQ1->id], [
            'store_id' => $store1->id, 'cccd' => '079095000101', 'position' => 'Cửa hàng trưởng Q1', 'salary' => 18000000, 'hired_at' => '2024-03-01', 'status' => 'active',
        ]);

        $staffQ1 = User::updateOrCreate(['email' => 'barista.q1@gmail.com'], [
            'name' => 'Trần Minh Khuê (Barista Q1)',
            'phone' => '0902000002',
            'password' => Hash::make('123456'),
            'role' => 'staff',
            'role_id' => $staffRole?->id,
            'store_id' => $store1->id,
            'status' => true,
        ]);
        StaffProfile::updateOrCreate(['user_id' => $staffQ1->id], [
            'store_id' => $store1->id, 'cccd' => '079098000202', 'position' => 'Barista Senior', 'salary' => 10500000, 'hired_at' => '2024-06-15', 'status' => 'active',
        ]);

        // 5. 5 Shippers across 3 branches
        $shipperConfigs = [
            ['name' => 'Nguyễn Văn Hùng', 'email' => 'shipper1@gmail.com', 'phone' => '0931000001', 'store' => $store1, 'plate' => '59T1-123.45', 'status' => 'idle', 'lat' => 10.7751, 'lng' => 106.7025],
            ['name' => 'Phạm Quốc Đạt', 'email' => 'shipper2@gmail.com', 'phone' => '0931000002', 'store' => $store1, 'plate' => '59P2-678.90', 'status' => 'busy', 'lat' => 10.7782, 'lng' => 106.6988],
            ['name' => 'Võ Thành Tài', 'email' => 'shipper3@gmail.com', 'phone' => '0931000003', 'store' => $store2, 'plate' => '59X3-456.12', 'status' => 'idle', 'lat' => 10.8045, 'lng' => 106.7310],
            ['name' => 'Đặng Hoàng Phúc', 'email' => 'shipper4@gmail.com', 'phone' => '0931000004', 'store' => $store3, 'plate' => '59K1-889.22', 'status' => 'idle', 'lat' => 10.7765, 'lng' => 106.6870],
            ['name' => 'Bùi Minh Nhật', 'email' => 'shipper5@gmail.com', 'phone' => '0931000005', 'store' => $store3, 'plate' => '59H2-334.77', 'status' => 'offline', 'lat' => 10.7730, 'lng' => 106.6910],
        ];
        $shippers = [];
        foreach ($shipperConfigs as $idx => $sc) {
            $su = User::updateOrCreate(['email' => $sc['email']], [
                'name' => $sc['name'],
                'phone' => $sc['phone'],
                'password' => Hash::make('123456'),
                'role' => 'shipper',
                'role_id' => $shipperRole?->id,
                'store_id' => $sc['store']->id,
                'status' => true,
            ]);
            $shippers[] = Shipper::updateOrCreate(['user_id' => $su->id], [
                'store_id' => $sc['store']->id,
                'cccd' => '07909900030' . ($idx + 1),
                'vehicle_type' => 'Xe máy tay ga',
                'license_plate' => $sc['plate'],
                'work_status' => $sc['status'],
                'base_commission' => 15000,
                'rating_avg' => 4.8 + ($idx % 3) * 0.07,
                'total_deliveries' => 30 + ($idx * 12),
                'current_lat' => $sc['lat'],
                'current_lng' => $sc['lng'],
                'last_location_at' => now(),
                'hired_at' => now()->subMonths(4),
            ]);
        }

        // 6. Categories & Brands
        $cats = [
            Category::firstOrCreate(['slug' => 'ca-phe-truyen-thong'], ['name' => 'Cà Phê Truyền Thống', 'sort_order' => 1, 'status' => true]),
            Category::firstOrCreate(['slug' => 'ca-phe-pha-may'], ['name' => 'Cà Phê Pha Máy (Espresso)', 'sort_order' => 2, 'status' => true]),
            Category::firstOrCreate(['slug' => 'tra-sua-dam-vi'], ['name' => 'Trà Sữa Đậm Vị', 'sort_order' => 3, 'status' => true]),
            Category::firstOrCreate(['slug' => 'tra-trai-cay-tuoi'], ['name' => 'Trà Trái Cây Thanh Mát', 'sort_order' => 4, 'status' => true]),
            Category::firstOrCreate(['slug' => 'da-xay-matcha'], ['name' => 'Đá Xay & Matcha Hảo Hạng', 'sort_order' => 5, 'status' => true]),
            Category::firstOrCreate(['slug' => 'banh-ngot-an-kem'], ['name' => 'Bánh Ngọt & Bakery', 'sort_order' => 6, 'status' => true]),
        ];
        $brandPheLa = Brand::firstOrCreate(['slug' => 'phe-la'], ['name' => 'Phê La (Ô Long Đặc Sản)', 'status' => true]);
        $brandHighlands = Brand::firstOrCreate(['slug' => 'highlands-coffee'], ['name' => 'Highlands Coffee', 'status' => true]);
        $brandPhucLong = Brand::firstOrCreate(['slug' => 'phuc-long'], ['name' => 'Phúc Long Coffee & Tea', 'status' => true]);
        $brandTCH = Brand::firstOrCreate(['slug' => 'the-coffee-house'], ['name' => 'The Coffee House', 'status' => true]);
        $brands = [$brandPheLa, $brandHighlands, $brandPhucLong, $brandTCH];

        // 7. 10 Toppings
        $toppingDefs = [
            ['Trân Châu Hoàng Kim', 10000], ['Kem Cheese Macchiato', 14000], ['Trân Châu Ô Long', 12000],
            ['Pudding Trứng Dẻo', 10000], ['Thạch Củ Năng Giòn', 12000], ['Thạch Cà Phê Phin', 8000],
            ['Trân Châu Trắng 3Q', 10000], ['Kem Sữa Muối Biển', 14000], ['Đào Miếng Ngâm', 15000],
            ['Thạch Nha Đam Tươi', 10000],
        ];
        $toppingModels = [];
        foreach ($toppingDefs as [$tName, $tPrice]) {
            $t = Topping::updateOrCreate(['name' => $tName], ['price' => $tPrice, 'status' => true]);
            $toppingModels[] = $t;
            foreach ($stores as $st) {
                BranchToppingStock::updateOrCreate(['store_id' => $st->id, 'topping_id' => $t->id], ['is_available' => true]);
            }
        }

        // 8. 20 Products + Sizes S/M/L + ProductToppings + BranchStock
        $extraDrinks = [
            ['ca-phe-muoi-hue', 'Cà Phê Muối Cốm Cổ Truyền', 0, 39000, 35000, true, true],
            ['tra-sua-o-long-nuong', 'Trà Sữa Ô Long Nướng Khói', 2, 48000, 45000, true, true],
            ['tra-dao-cam-sa-tuoi', 'Trà Đào Cam Sả Tươi', 3, 52000, 49000, true, true],
            ['bac-xiu-kem-beo', 'Bạc Xỉu Sữa Tươi Kem Béo', 0, 35000, 32000, true, false],
            ['matcha-latte-yen-mach', 'Matcha Latte Sữa Yến Mạch', 4, 58000, 55000, true, true],
            ['banh-croissant-bo-toi', 'Bánh Sừng Bò Croissant Bơ Tỏi', 5, 35000, 30000, false, false],
            ['ca-phe-sua-da-sai-gon', 'Cà Phê Sữa Đá Sài Gòn', 0, 32000, null, true, true],
            ['espresso-caramel-macchiato', 'Caramel Macchiato Đá', 1, 55000, 49000, true, false],
            ['cold-brew-cam-vang', 'Cold Brew Cam Vàng Tươi', 1, 54000, null, true, true],
            ['latte-hanh-nhan', 'Latte Sữa Hạnh Nhân Nóng', 1, 52000, null, true, false],
            ['tra-sua-lai-sua-tuoi', 'Trà Lài Sữa Tươi Trân Châu', 2, 46000, 42000, true, true],
            ['hong-tra-kem-cheese', 'Hồng Trà Kem Cheese Mặn', 2, 49000, null, true, false],
            ['tra-sua-khoai-mon-nghieng', 'Trà Sữa Khoai Môn Nghiền', 2, 54000, 49000, true, true],
            ['tra-sen-vang-macchiato', 'Trà Sen Vàng Củ Năng', 3, 52000, 47000, true, true],
            ['tra-vai-hoa-hong', 'Trà Vải Hoa Hồng Đà Lạt', 3, 50000, null, true, false],
            ['tra-mang-cau-xiem', 'Trà Mãng Cầu Xiêm Tươi', 3, 56000, 52000, true, true],
            ['chocolate-cookie-da-xay', 'Chocolate Cookie Đá Xay', 4, 62000, 58000, true, false],
            ['matcha-da-xay-kem-tuoi', 'Matcha Uji Đá Xay Kem Tươi', 4, 65000, null, true, true],
            ['tiramisu-ca-phe', 'Bánh Tiramisu Cà Phê Phin', 5, 45000, null, false, false],
            ['mousse-tra-xanh-matcha', 'Bánh Mousse Trà Xanh Nhật', 5, 48000, 42000, false, false],
        ];

        $productsList = [];
        foreach ($extraDrinks as $idx => [$slug, $name, $catIdx, $price, $sale, $customizable, $best]) {
            $p = Product::updateOrCreate(['slug' => $slug], [
                'category_id' => $cats[$catIdx]->id,
                'brand_id' => $brands[$idx % count($brands)]->id,
                'name' => $name,
                'price' => $price,
                'sale_price' => $sale,
                'size_up_price' => $customizable ? 6000 : 0,
                'is_customizable' => $customizable,
                'is_best_seller' => $best,
                'is_new' => $idx >= 12,
                'max_toppings' => $customizable ? 5 : 0,
                'stock' => 120,
                'description' => "Hương vị thủ công chuẩn Brew Atelier cho món {$name}.",
                'status' => true,
            ]);
            $productsList[] = $p;

            if ($customizable) {
                $baseP = $sale ?? $price;
                ProductSize::updateOrCreate(['product_id' => $p->id, 'size_code' => 'S'], ['price' => max(20000, $baseP - 4000), 'is_default' => false]);
                ProductSize::updateOrCreate(['product_id' => $p->id, 'size_code' => 'M'], ['price' => $baseP, 'is_default' => true]);
                ProductSize::updateOrCreate(['product_id' => $p->id, 'size_code' => 'L'], ['price' => $baseP + 6000, 'is_default' => false]);
                $p->allowedToppings()->sync(collect($toppingModels)->take(6)->pluck('id')->toArray());
            }

            foreach ($stores as $st) {
                BranchProductStock::updateOrCreate(['store_id' => $st->id, 'product_id' => $p->id], ['is_available' => true, 'stock' => 80]);
            }
        }

        // 9. 5 Vouchers
        $vouchers = [
            ['CHAOBANMOI', 'Ưu đãi bạn mới giảm 30%', 'percent', 30, 40000, 30000],
            ['FREESHIP', 'Miễn phí giao hàng toàn thành phố', 'fixed', 20000, 60000, 20000],
            ['COFFEELOVER', 'Giảm 15k cho tín đồ cà phê sáng', 'fixed', 15000, 50000, 15000],
            ['TRASUA20', 'Giảm 20% khung giờ vàng trà sữa', 'percent', 20, 70000, 25000],
            ['VIPGOLD', 'Đặc quyền hạng Vàng giảm 35k', 'fixed', 35000, 120000, 35000],
        ];
        foreach ($vouchers as [$code, $vName, $type, $val, $min, $max]) {
            Voucher::updateOrCreate(['code' => $code], [
                'name' => $vName,
                'discount_type' => $type,
                'discount_value' => $val,
                'min_order_amount' => $min,
                'max_discount_amount' => $max,
                'start_date' => now()->subDays(5),
                'end_date' => now()->addMonths(3),
                'usage_limit' => 500,
                'status' => true,
            ]);
        }

        // 10. Khách hàng thành viên mẫu
        $member1 = User::updateOrCreate(['email' => 'user@gmail.com'], [
            'name' => 'Nguyễn Hoàng Nam', 'phone' => '0987654321', 'address' => '72 Lê Thánh Tôn, Q1, TP.HCM',
            'password' => Hash::make('password123'), 'role' => 'member', 'role_id' => $memberRole?->id,
            'loyalty_points' => 145, 'loyalty_tier' => 'silver', 'total_spent' => 1450000, 'status' => true,
        ]);
        $member2 = User::updateOrCreate(['email' => 'linhdan@gmail.com'], [
            'name' => 'Trần Linh Đan', 'phone' => '0912345678', 'address' => 'Landmark 81, Bình Thạnh, TP.HCM',
            'password' => Hash::make('password123'), 'role' => 'member', 'role_id' => $memberRole?->id,
            'loyalty_points' => 360, 'loyalty_tier' => 'gold', 'total_spent' => 3600000, 'status' => true,
        ]);

        // Địa chỉ & Tọa độ GPS thực tế quanh 3 chi nhánh TP.HCM (Q1, Thủ Đức/Thảo Điền, Q3/Bình Thạnh)
        $realHcmcLocations = [
            ['addr' => '02 Công Xã Paris (Nhà Thờ Đức Bà), Q.1, TP.HCM', 'lat' => 10.7798, 'lng' => 106.6990, 'store_idx' => 0],
            ['addr' => '02 Hải Triều (Bitexco Financial), Q.1, TP.HCM', 'lat' => 10.7717, 'lng' => 106.7044, 'store_idx' => 0],
            ['addr' => '72 Lê Thánh Tôn (Vincom Đồng Khởi), Q.1, TP.HCM', 'lat' => 10.7779, 'lng' => 106.7019, 'store_idx' => 0],
            ['addr' => '135 Nam Kỳ Khởi Nghĩa (Dinh Độc Lập), Q.1, TP.HCM', 'lat' => 10.7769, 'lng' => 106.6954, 'store_idx' => 0],
            ['addr' => '34 Lê Duẩn (Deutsches Haus), Q.1, TP.HCM', 'lat' => 10.7825, 'lng' => 106.7003, 'store_idx' => 0],
            ['addr' => '07 Công Trường Lam Sơn, Q.1, TP.HCM', 'lat' => 10.7765, 'lng' => 106.7031, 'store_idx' => 0],
            ['addr' => '18 Tôn Đức Thắng, Bến Nghé, Q.1, TP.HCM', 'lat' => 10.7812, 'lng' => 106.7061, 'store_idx' => 0],
            ['addr' => '112 Nguyễn Đình Chiểu, Đa Kao, Q.1, TP.HCM', 'lat' => 10.7885, 'lng' => 106.6976, 'store_idx' => 0],
            ['addr' => '161 Xa Lộ Hà Nội (Vincom Thảo Điền), Thủ Đức', 'lat' => 10.8022, 'lng' => 106.7412, 'store_idx' => 1],
            ['addr' => '188 Nguyễn Văn Hưởng, Thảo Điền, Thủ Đức', 'lat' => 10.8095, 'lng' => 106.7318, 'store_idx' => 1],
            ['addr' => '45 Quốc Hương, Thảo Điền, Thủ Đức', 'lat' => 10.8034, 'lng' => 106.7294, 'store_idx' => 1],
            ['addr' => '88 Song Hành, An Phú, Thủ Đức', 'lat' => 10.7995, 'lng' => 106.7458, 'store_idx' => 1],
            ['addr' => '120 Trần Não, Bình An, Thủ Đức', 'lat' => 10.7931, 'lng' => 106.7278, 'store_idx' => 1],
            ['addr' => '01 Công Trường Quốc Tế (Hồ Con Rùa), Q.3, TP.HCM', 'lat' => 10.7827, 'lng' => 106.6959, 'store_idx' => 2],
            ['addr' => '214 Võ Thị Sáu, Phường 7, Q.3, TP.HCM', 'lat' => 10.7834, 'lng' => 106.6852, 'store_idx' => 2],
            ['addr' => '310 Cách Mạng Tháng 8, Q.3, TP.HCM', 'lat' => 10.7774, 'lng' => 106.6815, 'store_idx' => 2],
            ['addr' => '95 Bà Huyện Thanh Quan, Q.3, TP.HCM', 'lat' => 10.7791, 'lng' => 106.6844, 'store_idx' => 2],
            ['addr' => '208 Nguyễn Hữu Cảnh (Landmark 81), Bình Thạnh', 'lat' => 10.7950, 'lng' => 106.7218, 'store_idx' => 1],
        ];

        // 11. Seed 30 Orders phủ đủ mọi trạng thái vòng đời (nếu tổng đơn < 30)
        $existingCount = Order::count();
        if ($existingCount < 30) {
            $lifecyclePool = [
                'pending', 'pending', 'pending',
                'confirmed', 'confirmed', 'confirmed',
                'preparing', 'preparing', 'preparing',
                'ready', 'ready', 'ready',
                'waiting_shipper', 'waiting_shipper', 'waiting_shipper',
                'delivering', 'delivering', 'delivering',
                'delivered', 'delivered', 'delivered',
                'completed', 'completed', 'completed', 'completed', 'completed',
                'cancelled', 'cancelled',
                'failed', 'failed',
            ];
            $legacyMap = [
                'pending' => 0, 'confirmed' => 1, 'preparing' => 1, 'ready' => 1,
                'waiting_shipper' => 2, 'delivering' => 2, 'delivered' => 3,
                'completed' => 3, 'cancelled' => 4, 'failed' => 4,
            ];

            for ($i = 1; $i <= (30 - $existingCount); $i++) {
                $lc = $lifecyclePool[$i % count($lifecyclePool)];
                $loc = $realHcmcLocations[$i % count($realHcmcLocations)];
                $st = $stores[$loc['store_idx']];
                $prod = $productsList[$i % count($productsList)];
                $hasShipper = in_array($lc, ['waiting_shipper', 'delivering', 'delivered', 'completed', 'failed'], true);
                $sh = $hasShipper ? $shippers[$i % count($shippers)] : null;
                $orderType = ($i % 5 === 0 && !$hasShipper) ? 'pickup' : 'delivery';
                $payMethod = ($i % 3 === 0) ? 'momo' : 'cod';
                $sub = (float) ($prod->sale_price ?? $prod->price) * 2;
                $shipFee = $orderType === 'pickup' ? 0 : 15000;
                $total = $sub + $shipFee;
                $createdAt = now()->subHours(($i * 4))->subMinutes($i * 7);

                $ord = Order::create([
                    'user_id' => ($i % 2 === 0) ? $member1->id : $member2->id,
                    'store_id' => $st->id,
                    'shipper_id' => $sh?->id,
                    'order_code' => 'CF30_' . str_pad((string) ($existingCount + $i), 3, '0', STR_PAD_LEFT),
                    'receiver_name' => ($i % 2 === 0) ? 'Nguyễn Hoàng Nam' : 'Trần Linh Đan',
                    'phone' => ($i % 2 === 0) ? '0987654321' : '0912345678',
                    'address' => $orderType === 'pickup' ? "Lấy tại quầy {$st->name}" : $loc['addr'],
                    'customer_lat' => $orderType === 'pickup' ? $st->latitude : $loc['lat'],
                    'customer_lng' => $orderType === 'pickup' ? $st->longitude : $loc['lng'],
                    'payment_method' => $payMethod,
                    'payment_status' => in_array($lc, ['delivered', 'completed'], true) || $payMethod === 'momo' ? 'paid' : 'unpaid',
                    'order_type' => $orderType,
                    'shipping_fee' => $shipFee,
                    'delivery_distance_km' => 2.4,
                    'shipper_earning' => $orderType === 'delivery' ? 18000 : 0,
                    'total_amount' => $total,
                    'points_earned' => $lc === 'completed' ? (int) floor($total / 10000) : 0,
                    'points_awarded' => $lc === 'completed',
                    'status' => $legacyMap[$lc],
                    'lifecycle_status' => $lc,
                    'ready_at' => in_array($lc, ['ready', 'waiting_shipper', 'delivering', 'delivered', 'completed'], true) ? $createdAt->copy()->addMinutes(8) : null,
                    'delivered_at' => in_array($lc, ['delivered', 'completed'], true) ? $createdAt->copy()->addMinutes(22) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                OrderDetail::create([
                    'order_id' => $ord->id,
                    'product_id' => $prod->id,
                    'quantity' => 2,
                    'price' => $prod->sale_price ?? $prod->price,
                    'size' => 'L',
                    'sugar_level' => '70%',
                    'ice_level' => '70%',
                    'toppings' => [['name' => 'Trân Châu Hoàng Kim', 'price' => 10000]],
                ]);

                OrderStatusHistory::create([
                    'order_id' => $ord->id,
                    'changed_by' => $admin->id,
                    'from_status' => 'pending',
                    'to_status' => $lc,
                    'note' => "Dữ liệu mẫu khởi tạo ở trạng thái {$lc}",
                    'created_at' => $createdAt,
                ]);

                Payment::create([
                    'order_id' => $ord->id,
                    'method' => $payMethod,
                    'amount' => $total,
                    'status' => $ord->payment_status === 'paid' ? 'paid' : 'pending',
                    'paid_at' => $ord->payment_status === 'paid' ? $createdAt : null,
                ]);

                if ($sh) {
                    DeliveryAssignment::create([
                        'order_id' => $ord->id,
                        'shipper_id' => $sh->id,
                        'assigned_by' => $admin->id,
                        'assign_type' => ($i % 2 === 0) ? 'auto' : 'manual',
                        'status' => $lc === 'failed' ? 'failed' : (in_array($lc, ['delivered', 'completed'], true) ? 'completed' : 'accepted'),
                        'offered_at' => $createdAt,
                        'responded_at' => $createdAt->copy()->addSeconds(15),
                    ]);

                    if (in_array($lc, ['delivered', 'completed'], true)) {
                        ShipperEarning::create([
                            'shipper_id' => $sh->id,
                            'order_id' => $ord->id,
                            'base_fee' => 15000,
                            'distance_bonus' => 3000,
                            'peak_bonus' => 0,
                            'total_earning' => 18000,
                            'status' => 'earned',
                        ]);

                        if ($payMethod === 'cod') {
                            $settle = CodSettlement::firstOrCreate(
                                ['shipper_id' => $sh->id, 'settlement_date' => today()],
                                ['store_id' => $sh->store_id, 'total_cod_collected' => 0, 'total_settled' => 0, 'balance_due' => 0, 'status' => 'pending']
                            );
                            $newCol = (float) $settle->total_cod_collected + $total;
                            $settle->update(['total_cod_collected' => $newCol, 'balance_due' => $newCol]);
                        }
                    }

                    if ($lc === 'failed') {
                        DeliveryFailure::create([
                            'order_id' => $ord->id,
                            'shipper_id' => $sh->id,
                            'reason_code' => 'unreachable',
                            'note' => 'Gọi khách 3 lần không nghe máy.',
                        ]);
                    }
                }
            }
        }

        // 12. Audit Log & Loyalty Transaction mẫu
        AuditLog::firstOrCreate(['action' => 'system.seed_full_fb'], [
            'user_id' => $admin->id,
            'target_type' => 'System',
            'new_values' => ['message' => 'Khởi tạo dữ liệu đầy đủ Admin & Shipper'],
            'created_at' => now(),
        ]);

        LoyaltyTransaction::firstOrCreate(['reason' => 'Khởi tạo hạng Bạc thành viên'], [
            'user_id' => $member1->id,
            'points_change' => 145,
            'type' => 'earn',
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);
    }
}
