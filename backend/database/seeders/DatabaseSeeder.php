<?php

namespace Database\Seeders;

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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database for Coffee & Milk Tea Ordering App.
     */
    public function run(): void
    {
        // 1. Tạo tài khoản Admin Barista & Member
        $admin = User::firstOrCreate(['email' => 'admin@gmail.com'], [
            'name' => 'Quản Trị Viên (Barista Manager)',
            'phone' => '0901234567',
            'address' => 'Chi nhánh Flagship Quận 1, TP.HCM',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'status' => true,
        ]);

        $member = User::firstOrCreate(['email' => 'user@gmail.com'], [
            'name' => 'Nguyễn Hoàng Nam (Khách VIP)',
            'phone' => '0987654321',
            'address' => '72 Lê Thánh Tôn, Bến Nghé, Quận 1, TP.HCM',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'status' => true,
        ]);

        $member2 = User::firstOrCreate(['email' => 'linhdan@gmail.com'], [
            'name' => 'Trần Linh Đan',
            'phone' => '0912345678',
            'address' => 'Toà Landmark 81, Bình Thạnh, TP.HCM',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'status' => true,
        ]);

        // 2. Tạo Danh mục Cà phê & Trà sữa
        $catTraditionalCoffee = Category::firstOrCreate(['slug' => 'ca-phe-truyen-thong'], [
            'name' => 'Cà Phê Truyền Thống',
            'status' => true,
        ]);

        $catMachineCoffee = Category::firstOrCreate(['slug' => 'ca-phe-pha-may'], [
            'name' => 'Cà Phê Pha Máy (Espresso)',
            'status' => true,
        ]);

        $catMilkTea = Category::firstOrCreate(['slug' => 'tra-sua-dam-vi'], [
            'name' => 'Trà Sữa Đậm Vị',
            'status' => true,
        ]);

        $catFruitTea = Category::firstOrCreate(['slug' => 'tra-trai-cay-tuoi'], [
            'name' => 'Trà Trái Cây Thanh Mát',
            'status' => true,
        ]);

        $catIceBlended = Category::firstOrCreate(['slug' => 'da-xay-matcha'], [
            'name' => 'Đá Xay & Matcha Hảo Hạng',
            'status' => true,
        ]);

        $catPastry = Category::firstOrCreate(['slug' => 'banh-ngot-an-kem'], [
            'name' => 'Bánh Ngọt & Bakery',
            'status' => true,
        ]);

        // 3. Tạo Thương hiệu / Chuỗi Cửa Hàng
        $brandPheLa = Brand::firstOrCreate(['slug' => 'phe-la'], [
            'name' => 'Phê La (Ô Long Đặc Sản)',
            'status' => true,
        ]);

        $brandHighlands = Brand::firstOrCreate(['slug' => 'highlands-coffee'], [
            'name' => 'Highlands Coffee',
            'status' => true,
        ]);

        $brandPhucLong = Brand::firstOrCreate(['slug' => 'phuc-long'], [
            'name' => 'Phúc Long Coffee & Tea',
            'status' => true,
        ]);

        $brandTCH = Brand::firstOrCreate(['slug' => 'the-coffee-house'], [
            'name' => 'The Coffee House',
            'status' => true,
        ]);

        // 4. Tạo Toppings đặc sản Cà phê & Trà sữa
        $topGoldBoba = Topping::firstOrCreate(['name' => 'Trân Châu Hoàng Kim'], [
            'price' => 10000,
            'status' => true,
        ]);

        $topCheese = Topping::firstOrCreate(['name' => 'Kem Cheese Macchiato'], [
            'price' => 14000,
            'status' => true,
        ]);

        $topOolongBoba = Topping::firstOrCreate(['name' => 'Trân Châu Ô Long'], [
            'price' => 12000,
            'status' => true,
        ]);

        $topPudding = Topping::firstOrCreate(['name' => 'Pudding Trứng Dẻo'], [
            'price' => 10000,
            'status' => true,
        ]);

        $topWaterChestnut = Topping::firstOrCreate(['name' => 'Thạch Củ Năng Giòn'], [
            'price' => 12000,
            'status' => true,
        ]);

        // 5. Tạo Vouchers ưu đãi
        Voucher::firstOrCreate(['code' => 'CHAOBANMOI'], [
            'name' => 'Ưu đãi bạn mới giảm 30%',
            'discount_type' => 'percent',
            'discount_value' => 30,
            'min_order_amount' => 40000,
            'max_discount_amount' => 30000,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonths(3),
            'usage_limit' => 500,
            'used_count' => 12,
            'status' => true,
        ]);

        Voucher::firstOrCreate(['code' => 'FREESHIP'], [
            'name' => 'Miễn phí giao hàng toàn thành phố',
            'discount_type' => 'fixed',
            'discount_value' => 20000,
            'min_order_amount' => 60000,
            'max_discount_amount' => 20000,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonths(2),
            'usage_limit' => 1000,
            'used_count' => 45,
            'status' => true,
        ]);

        Voucher::firstOrCreate(['code' => 'COFFEELOVER'], [
            'name' => 'Giảm 15k cho tín đồ cà phê sáng',
            'discount_type' => 'fixed',
            'discount_value' => 15000,
            'min_order_amount' => 50000,
            'max_discount_amount' => 15000,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'usage_limit' => 300,
            'used_count' => 8,
            'status' => true,
        ]);

        // 6. Tạo Chi nhánh quán (Stores)
        $store1 = Store::firstOrCreate(['name' => 'Brew Atelier Flagship Nguyễn Huệ'], [
            'address' => '68 Nguyễn Huệ, Bến Nghé, Quận 1, TP.HCM',
            'phone' => '028 3822 8899',
            'open_time' => '07:00',
            'close_time' => '23:00',
            'status' => true,
        ]);

        $store2 = Store::firstOrCreate(['name' => 'Brew Atelier Thảo Điền'], [
            'address' => '25 Xuân Thủy, Thảo Điền, TP. Thủ Đức',
            'phone' => '028 3744 6677',
            'open_time' => '07:30',
            'close_time' => '22:30',
            'status' => true,
        ]);

        $store3 = Store::firstOrCreate(['name' => 'Brew Atelier Võ Văn Tần'], [
            'address' => '142 Võ Văn Tần, Phường 6, Quận 3, TP.HCM',
            'phone' => '028 3930 5544',
            'open_time' => '07:00',
            'close_time' => '22:00',
            'status' => true,
        ]);

        // 7. Tạo Banners Quảng Cáo trên App Di Động
        Banner::firstOrCreate(['title' => 'Cà Phê Muối Cốm — Hương Vị Di Sản'], [
            'subtitle' => 'Giảm ngay 30% cho bạn mới nhập mã CHAOBANMOI',
            'link_type' => 'voucher',
            'link_value' => 'CHAOBANMOI',
            'sort_order' => 1,
            'status' => true,
        ]);

        Banner::firstOrCreate(['title' => 'Trà Sữa Ô Long Nướng Khói Đà Lạt'], [
            'subtitle' => 'Tặng thêm Trân Châu Hoàng Kim khi nâng Size L',
            'link_type' => 'category',
            'link_value' => 'tra-sua-dam-vi',
            'sort_order' => 2,
            'status' => true,
        ]);

        Banner::firstOrCreate(['title' => 'Freeship 0Đ Cho Đơn Từ 60.000đ'], [
            'subtitle' => 'Áp dụng toàn thành phố khi đặt qua App di động',
            'link_type' => 'voucher',
            'link_value' => 'FREESHIP',
            'sort_order' => 3,
            'status' => true,
        ]);

        // 8. Tạo Sản phẩm Đồ Uống Mẫu (Cà phê & Trà sữa)
        $p1 = Product::updateOrCreate(['slug' => 'ca-phe-muoi-hue'], [
            'category_id' => $catTraditionalCoffee->id,
            'brand_id' => $brandPheLa->id,
            'name' => 'Cà Phê Muối Cốm Cổ Truyền',
            'price' => 39000,
            'sale_price' => 35000,
            'size_up_price' => 6000,
            'is_customizable' => true,
            'is_best_seller' => true,
            'stock' => 120,
            'description' => 'Cà phê phin Robusta Tây Nguyên kết hợp lớp kem muối béo ngậy thơm nồng hương cốm non.',
            'status' => true,
        ]);

        $p2 = Product::updateOrCreate(['slug' => 'tra-sua-o-long-nuong'], [
            'category_id' => $catMilkTea->id,
            'brand_id' => $brandPheLa->id,
            'name' => 'Trà Sữa Ô Long Nướng Khói',
            'price' => 48000,
            'sale_price' => 45000,
            'size_up_price' => 8000,
            'is_customizable' => true,
            'is_best_seller' => true,
            'stock' => 200,
            'description' => 'Lá trà Ô Long tuyển chọn từ cao nguyên Đà Lạt được sao sấy nhiệt độ cao cho hậu vị thơm khói đặc trưng.',
            'status' => true,
        ]);

        $p3 = Product::updateOrCreate(['slug' => 'tra-dao-cam-sa-tuoi'], [
            'category_id' => $catFruitTea->id,
            'brand_id' => $brandTCH->id,
            'name' => 'Trà Đào Cam Sả Tươi',
            'price' => 52000,
            'sale_price' => 49000,
            'size_up_price' => 7000,
            'is_customizable' => true,
            'is_best_seller' => true,
            'stock' => 150,
            'description' => 'Vị thanh ngọt của đào mọng nước quyện cùng hương sả nồng ấm và vị chua dịu của cam tươi.',
            'status' => true,
        ]);

        $p4 = Product::updateOrCreate(['slug' => 'bac-xiu-kem-beo'], [
            'category_id' => $catTraditionalCoffee->id,
            'brand_id' => $brandHighlands->id,
            'name' => 'Bạc Xỉu Sữa Tươi Kem Béo',
            'price' => 35000,
            'sale_price' => 32000,
            'size_up_price' => 6000,
            'is_customizable' => true,
            'is_best_seller' => false,
            'stock' => 100,
            'description' => 'Sự hòa quyện tuyệt vời giữa 3 tầng sữa đặc, sữa tươi nguyên kem và cà phê phin đậm đà.',
            'status' => true,
        ]);

        $p5 = Product::updateOrCreate(['slug' => 'matcha-latte-yen-mach'], [
            'category_id' => $catIceBlended->id,
            'brand_id' => $brandPhucLong->id,
            'name' => 'Matcha Latte Sữa Yến Mạch',
            'price' => 58000,
            'sale_price' => 55000,
            'size_up_price' => 9000,
            'is_customizable' => true,
            'is_best_seller' => true,
            'stock' => 80,
            'description' => 'Bột matcha Uji Nhật Bản kết hợp cùng sữa yến mạch thơm lành thuần tự nhiên.',
            'status' => true,
        ]);

        $p6 = Product::updateOrCreate(['slug' => 'banh-croissant-bo-toi'], [
            'category_id' => $catPastry->id,
            'brand_id' => $brandHighlands->id,
            'name' => 'Bánh Sừng Bò Croissant Bơ Tỏi',
            'price' => 35000,
            'sale_price' => 30000,
            'size_up_price' => 0,
            'is_customizable' => false,
            'is_best_seller' => false,
            'stock' => 60,
            'description' => 'Bánh sừng bò ngàn lớp nướng giòn rụm với bơ Pháp thơm lừng và sốt tỏi thảo mộc.',
            'status' => true,
        ]);

        // 9. Tạo Đơn hàng Mẫu Đặt đồ uống
        $order1 = Order::updateOrCreate(['order_code' => 'CF' . date('Ymd') . '0001'], [
            'user_id' => $member->id,
            'store_id' => $store1->id,
            'receiver_name' => 'Nguyễn Hoàng Nam',
            'phone' => '0987654321',
            'address' => '72 Lê Thánh Tôn, Bến Nghé, Quận 1, TP.HCM',
            'payment_method' => 'cod',
            'order_type' => 'delivery',
            'voucher_code' => 'FREESHIP',
            'discount_amount' => 20000,
            'shipping_fee' => 20000,
            'total_amount' => 112000,
            'note' => 'Giao trước 11h trưa, mang lên phòng 502 toà nhà Vincom giúp mình nhé.',
            'status' => 1, // 1 = Đang chuẩn bị / Barista đang pha chế
        ]);

        OrderDetail::firstOrCreate([
            'order_id' => $order1->id,
            'product_id' => $p2->id,
        ], [
            'quantity' => 1,
            'price' => 59000, // 45k + 14k kem cheese
            'size' => 'L',
            'sugar_level' => '50%',
            'ice_level' => '70%',
            'toppings' => [
                ['name' => 'Kem Cheese Macchiato', 'price' => 14000],
            ],
            'note' => 'Kem cheese để lớp dày',
        ]);

        OrderDetail::firstOrCreate([
            'order_id' => $order1->id,
            'product_id' => $p1->id,
        ], [
            'quantity' => 1,
            'price' => 45000, // 35k + 10k trân châu hoàng kim
            'size' => 'M',
            'sugar_level' => '30%',
            'ice_level' => '100%',
            'toppings' => [
                ['name' => 'Trân Châu Hoàng Kim', 'price' => 10000],
            ],
            'note' => 'Cà phê đậm vị',
        ]);

        // Đơn hàng 2: Lấy tại quán (Takeaway / Pickup)
        $order2 = Order::updateOrCreate(['order_code' => 'CF' . date('Ymd') . '0002'], [
            'user_id' => $member2->id,
            'store_id' => $store1->id,
            'receiver_name' => 'Trần Linh Đan',
            'phone' => '0912345678',
            'address' => 'Lấy tại quầy Barista Chi nhánh Nguyễn Huệ Quận 1',
            'payment_method' => 'vnpay',
            'order_type' => 'pickup',
            'voucher_code' => 'CHAOBANMOI',
            'discount_amount' => 16500,
            'shipping_fee' => 0,
            'total_amount' => 87500,
            'note' => 'Đến lấy lúc 12h30, chuẩn bị sẵn túi đựng 2 ly.',
            'status' => 0, // 0 = Chờ tiếp nhận
        ]);

        OrderDetail::firstOrCreate([
            'order_id' => $order2->id,
            'product_id' => $p3->id,
        ], [
            'quantity' => 1,
            'price' => 49000,
            'size' => 'L',
            'sugar_level' => '70%',
            'ice_level' => '50%',
            'toppings' => [
                ['name' => 'Thạch Củ Năng Giòn', 'price' => 12000],
            ],
            'note' => 'Nhiều miếng đào giòn',
        ]);

        OrderDetail::firstOrCreate([
            'order_id' => $order2->id,
            'product_id' => $p5->id,
        ], [
            'quantity' => 1,
            'price' => 55000,
            'size' => 'M',
            'sugar_level' => '50%',
            'ice_level' => 'Không đá (Nóng)',
            'toppings' => [],
            'note' => 'Uống ấm',
        ]);

        // Đơn hàng lịch sử 3 & 4 (trong 5 ngày trước) để biểu đồ 7 ngày có dữ liệu đẹp
        for ($d = 1; $d <= 4; $d++) {
            $pastOrder = Order::firstOrCreate(['order_code' => 'CFHIST0' . $d], [
                'user_id' => $member->id,
                'store_id' => $d % 2 === 0 ? $store2->id : $store3->id,
                'receiver_name' => $d % 2 === 0 ? 'Lê Minh Tuấn' : 'Phạm Thảo Vy',
                'phone' => '090988776' . $d,
                'address' => 'Quận 3, TP.HCM',
                'payment_method' => 'momo',
                'order_type' => 'delivery',
                'total_amount' => 95000 + ($d * 35000),
                'status' => 3, // Hoàn thành
                'created_at' => now()->subDays($d),
                'updated_at' => now()->subDays($d),
            ]);

            OrderDetail::firstOrCreate([
                'order_id' => $pastOrder->id,
                'product_id' => $d % 2 === 0 ? $p2->id : $p1->id,
            ], [
                'quantity' => 2,
                'price' => 45000,
                'size' => 'L',
                'sugar_level' => '70%',
                'ice_level' => '70%',
                'toppings' => [['name' => 'Trân Châu Ô Long', 'price' => 12000]],
            ]);
        }

        // 10. Tạo Đánh giá Đồ Uống từ Khách hàng (Reviews)
        Review::firstOrCreate([
            'product_id' => $p1->id,
            'user_id' => $member->id,
        ], [
            'order_id' => $order1->id,
            'rating' => 5,
            'comment' => 'Cà phê muối cốm béo thơm xuất sắc! Giao hàng nhanh vẫn còn nguyên lớp kem sữa bồng bềnh.',
            'status' => true,
        ]);

        Review::firstOrCreate([
            'product_id' => $p2->id,
            'user_id' => $member2->id,
        ], [
            'order_id' => $order2->id,
            'rating' => 5,
            'comment' => 'Trà Ô Long nướng hương khói rất rõ, 50% đường vừa vặn, kem cheese mặn nhẹ gây nghiện.',
            'status' => true,
        ]);

        Review::firstOrCreate([
            'product_id' => $p3->id,
            'user_id' => $member->id,
        ], [
            'rating' => 4,
            'comment' => 'Trà đào thanh mát, nhiều miếng đào giòn ngon. Sẽ đặt lại vào cuối tuần!',
            'status' => true,
        ]);

        Review::firstOrCreate([
            'product_id' => $p5->id,
            'user_id' => $member2->id,
        ], [
            'rating' => 5,
            'comment' => 'Matcha Uji chuẩn vị Nhật, kết hợp sữa yến mạch không bị ngấy.',
            'status' => true,
        ]);

        $this->call(FullFbDispatchSeeder::class);
    }
}
