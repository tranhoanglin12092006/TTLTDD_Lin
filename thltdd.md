# BÁO CÁO ĐỒ ÁN: ỨNG DỤNG ĐẶT CÀ PHÊ VÀ TRÀ SỮA DI ĐỘNG

---

## Chương 1. Tổng quan về đề tài

### 1.1. Tên đề tài
**Ứng dụng đặt cà phê và trà sữa di động** (*Brew Atelier — Coffee & Milk Tea Ordering System*)

### 1.2. Mô tả đề tài
“Ứng dụng đặt cà phê và trà sữa di động” là một ứng dụng trên điện thoại thông minh cho phép người dùng tìm kiếm cửa hàng, xem thực đơn, lựa chọn đồ uống, tùy chỉnh các thành phần của món uống (Size M/L, mức đường, mức đá, danh sách topping, ghi chú riêng) và đặt hàng trực tuyến (giao tận nơi hoặc đến lấy tại quầy) một cách nhanh chóng, thuận tiện.

Song song với ứng dụng di động dành cho khách hàng, hệ thống bao gồm **Backend RESTful API (Laravel)** và **Trang quản trị Web Admin (Artisan Brew Atelier)** giúp chủ quán và đội ngũ Barista quản lý toàn diện thực đơn, nguyên liệu topping, mã giảm giá, chi nhánh cửa hàng, banner quảng bá, đơn hàng pha chế thời gian thực, đánh giá khách hàng và tài khoản người dùng.

### 1.3. Mục tiêu và Phạm vi chức năng
- **Khách hàng (Mobile App - React Native):**
  - Đăng ký, đăng nhập, quản lý thông tin cá nhân (qua Laravel Sanctum Token).
  - Xem danh sách cửa hàng gần nhất, banner khuyến mãi, danh mục đồ uống, món mới, món khuyến mãi, món bán chạy (*Best Seller*).
  - Tùy chỉnh chi tiết từng ly đồ uống: chọn Size (`M`, `L`), mức đường (`0%`, `30%`, `50%`, `70%`, `100%`), mức đá (`Không đá/Nóng`, `30%`, `50%`, `70%`, `100%`), chọn nhiều topping kèm theo và ghi chú cho Barista.
  - Áp dụng mã giảm giá (Voucher), chọn hình thức **Giao tận nơi (`delivery`)** hoặc **Lấy tại quầy (`pickup`)**, theo dõi trạng thái đơn hàng, hủy đơn khi đang chờ duyệt và gửi đánh giá đồ uống.
- **Quản trị viên / Barista (Admin Web Portal):**
  - Theo dõi doanh thu, biểu đồ 7 ngày, tỷ trọng đơn hàng, top món bán chạy và hàng đợi pha chế.
  - Quản lý đầy đủ CRUD (có tìm kiếm, phân trang server-side, upload hình ảnh, thùng rác & khôi phục dữ liệu xóa mềm): Người dùng, Sản phẩm, Danh mục, Thương hiệu, Topping, Voucher, Chi nhánh cửa hàng, Banner, Đánh giá và Đơn hàng (kèm in phiếu pha chế & tem dán ly).

---

## Chương 2. Cơ sở lý thuyết

### 2.1. Ngôn ngữ lập trình và Framework Backend — Laravel
- **Laravel (PHP 8.2+):** Framework PHP mã nguồn mở theo mô hình **MVC (Model – View – Controller)**, được sử dụng để xây dựng hệ thống **RESTful API** cho ứng dụng di động và **Trang quản trị Admin**.
- Các thành phần chính sử dụng trong dự án:
  - **Eloquent ORM & Migrations:** Quản lý cấu trúc cơ sở dữ liệu, quan hệ giữa các bảng (`hasMany`, `belongsTo`), truy vấn dữ liệu và xóa mềm (`SoftDeletes`).
  - **FormRequest Validation (`ProductRequest`, `CategoryRequest`, `BrandRequest`, `OrderRequest`, `UserRequest`...):** Kiểm tra tính hợp lệ của dữ liệu đầu vào (ví dụ: không cho phép trùng tên sản phẩm/danh mục/thương hiệu/topping, giá khuyến mãi phải nhỏ hơn giá gốc).
  - **API Resources (`ProductResource`, `CategoryResource`, `BrandResource`, `OrderResource`, `OrderDetailResource`, `UserResource`):** Chuẩn hóa cấu trúc JSON trả về cho ứng dụng di động.
  - **Laravel Sanctum:** Xác thực người dùng trên ứng dụng di động bằng Bearer Token (`/api/login`, `/api/register`, `/api/orders/my`).
  - **Laravel Storage (`storage:link`):** Lưu trữ và phục vụ công khai file hình ảnh tải lên cho Sản phẩm, Danh mục, Thương hiệu, Topping, Chi nhánh và Banner.

### 2.2. Cơ sở dữ liệu — MySQL
Hệ quản trị cơ sở dữ liệu quan hệ **MySQL** (quản lý qua phpMyAdmin) lưu trữ toàn bộ dữ liệu hệ thống với cấu trúc các bảng đầy đủ như sau:

1. **`users`** *(Quản lý tài khoản khách hàng & quản trị viên)*:
   ```text
   users(id, name, email, phone, address, email_verified_at, password, role, status, remember_token, created_at, updated_at, deleted_at)
   ```
   - `role`: Phân quyền `'admin'`, `'member'`, `'user'`.
   - `status`: Trạng thái hoạt động / bị khóa (`boolean`).

2. **`categories`** *(Danh mục nhóm đồ uống & bánh ngọt, hỗ trợ danh mục đa cấp)*:
   ```text
   categories(id, parent_id, name, slug, image, status, created_at, updated_at, deleted_at)
   ```

3. **`brands`** *(Thương hiệu / Chuỗi đối tác đồ uống)*:
   ```text
   brands(id, name, slug, image, status, created_at, updated_at, deleted_at)
   ```

4. **`products`** *(Thực đơn đồ uống: Cà phê, Trà sữa, Trà trái cây, Đá xay & Bánh ngọt)*:
   ```text
   products(id, category_id, brand_id, name, slug, price, sale_price, size_up_price, is_customizable, is_best_seller, stock, description, image, status, created_at, updated_at, deleted_at)
   ```
   - `size_up_price`: Phụ thu khi nâng từ Size M lên Size L (mặc định `6000`).
   - `is_customizable`: Phân biệt đồ uống (cho chọn Đá/Đường/Size/Topping) và đồ ăn/bánh ngọt (`false`).
   - `is_best_seller`: Đánh dấu món nổi bật / Signature của quán.
   - Ràng buộc nghiệp vụ: `name` và `slug` không được trùng lặp trong hệ thống.

5. **`toppings`** *(Danh sách topping gọi thêm: Trân châu, Kem Cheese, Pudding, Thạch...)*:
   ```text
   toppings(id, name, price, image, status, created_at, updated_at, deleted_at)
   ```

6. **`vouchers`** *(Mã giảm giá / Chương trình khuyến mãi)*:
   ```text
   vouchers(id, code, name, discount_type, discount_value, min_order_amount, max_discount_amount, start_date, end_date, usage_limit, used_count, status, created_at, updated_at, deleted_at)
   ```
   - `discount_type`: `'percent'` (giảm theo %) hoặc `'fixed'` (giảm tiền cố định).

7. **`stores`** *(Hệ thống chi nhánh cửa hàng phục vụ giao hàng & nhận tại quầy)*:
   ```text
   stores(id, name, address, phone, open_time, close_time, image, status, created_at, updated_at, deleted_at)
   ```

8. **`banners`** *(Banner quảng cáo slider trên màn hình chính Mobile App)*:
   ```text
   banners(id, title, subtitle, image, link_type, link_value, sort_order, status, created_at, updated_at)
   ```
   - `link_type`: `'none'`, `'product'`, `'category'`, `'voucher'`.

9. **`orders`** *(Đơn đặt hàng đồ uống)*:
   ```text
   orders(id, user_id, store_id, order_code, receiver_name, phone, address, payment_method, order_type, voucher_code, discount_amount, shipping_fee, total_amount, note, status, created_at, updated_at)
   ```
   - `order_type`: `'delivery'` (giao tận nơi) hoặc `'pickup'` (nhận tại quầy).
   - `status`: `0` (Chờ tiếp nhận), `1` (Barista đang pha chế), `2` (Đang giao), `3` (Hoàn thành), `4` (Đã hủy).

10. **`order_details`** *(Chi tiết từng món uống & tùy chỉnh pha chế trong đơn hàng)*:
    ```text
    order_details(id, order_id, product_id, quantity, price, size, sugar_level, ice_level, toppings, note, created_at, updated_at)
    ```
    - `toppings`: Kiểu `JSON` lưu danh sách topping đã chọn và đơn giá tại thời điểm đặt.

11. **`reviews`** *(Đánh giá sao & nhận xét hương vị đồ uống của khách hàng)*:
    ```text
    reviews(id, user_id, product_id, order_id, rating, comment, status, created_at, updated_at)
    ```

12. **`personal_access_tokens`** *(Bảng lưu token xác thực API của Laravel Sanctum)*:
    ```text
    personal_access_tokens(id, tokenable_type, tokenable_id, name, token, abilities, last_used_at, expires_at, created_at, updated_at)
    ```

### 2.3. React Native (Ứng dụng di động)
- **React Native** là framework phát triển ứng dụng di động đa nền tảng (iOS và Android) sử dụng JavaScript/TypeScript và React.
- Trong đề tài, React Native đảm nhận giao diện người dùng cuối:
  - Hiển thị danh sách chi nhánh quán, banner ưu đãi, danh mục và menu đồ uống thông qua việc gọi các RESTful API từ Laravel.
  - Cho phép người dùng tùy biến công thức ly nước (Size, Đường, Đá, Topping), quản lý giỏ hàng, áp dụng mã Voucher, đặt đơn và theo dõi tiến trình pha chế theo thời gian thực.

### 2.4. Công nghệ Giao diện Quản trị Web (Admin Frontend)
- **Blade Template kết hợp Vue 3 + Tailwind CSS:** Xây dựng bảng điều khiển quản trị hiện đại (*Artisan Brew Atelier Pro Max*), hỗ trợ **Dark/Light Mode**, biểu đồ SVG phân tích doanh thu 7 ngày và tỷ trọng đơn hàng, phân trang đồng bộ trên mọi bảng dữ liệu và in phiếu pha chế Barista.

---

## Chương 3. Trang quản lý (Admin Web Portal)

Hệ thống trang quản trị sử dụng tiền tố `/admin`, hỗ trợ chuyển tab mượt mà, phân trang phía server (`5 / 10 / 20 / 50` dòng mỗi trang), tìm kiếm tức thì và chế độ Sáng/Tối:

1. **Tổng quan & Thống kê Barista (Dashboard)**
   - Đường dẫn: `http://127.0.0.1:8000/admin` hoặc `http://127.0.0.1:8000/admin/dashboard`
   - Chức năng: Hiển thị 6 thẻ KPI (Doanh thu, Tổng đơn hàng, Menu đồ uống, Chi nhánh, Voucher, Đánh giá & Thành viên), biểu đồ doanh thu 7 ngày gần nhất, biểu đồ tỷ trọng trạng thái đơn hàng, Top 5 đồ uống bán chạy nhất và hàng đợi pha chế mới nhất.

2. **Quản trị người dùng (Users)**
   - Đường dẫn: `http://127.0.0.1:8000/admin/users`
   - Chức năng: Xem danh sách có phân trang, tìm kiếm theo tên/email/SĐT, lọc theo vai trò (`member`, `admin`), thêm tài khoản mới, khóa/mở khóa tài khoản, đưa vào thùng rác và khôi phục/xóa vĩnh viễn.

3. **Quản lý sản phẩm / Menu Cà phê & Trà sữa (Products)**
   - Đường dẫn: `http://127.0.0.1:8000/admin/products`
   - Chức năng: Danh sách có phân trang, lọc theo danh mục/thương hiệu, thêm/sửa món có upload hình ảnh xem trước, cấu hình giá Size M, giá khuyến mãi, phụ thu nâng Size L, tùy chọn đồ uống (`is_customizable`), gắn nhãn Best Seller, kiểm tra ràng buộc **tên món không được trùng lặp**, quản lý thùng rác & khôi phục.

4. **Quản lý danh mục (Categories)**
   - Đường dẫn: `http://127.0.0.1:8000/admin/categories`
   - Chức năng: Quản lý nhóm đồ uống (hỗ trợ danh mục cha - con), phân trang, tìm kiếm, upload ảnh đại diện danh mục, kiểm tra trùng tên và quản lý thùng rác/khôi phục.

5. **Quản lý đơn hàng & Pha chế (Orders)**
   - Đường dẫn: `http://127.0.0.1:8000/admin/orders`
   - Chức năng: Phân trang, lọc theo trạng thái pha chế (`0` → `4`) và hình thức nhận hàng (`Lấy tại quầy` / `Giao tận nơi`), tìm theo mã đơn/tên khách/SĐT, xem chi tiết từng ly (Size, % Đường, % Đá, Topping, ghi chú khách), cập nhật trạng thái xử lý và **In Phiếu Pha Chế & Tem Ly Barista**.

6. **Quản lý thương hiệu (Brands)**
   - Đường dẫn: `http://127.0.0.1:8000/admin/brands`
   - Chức năng: Phân trang, tìm kiếm, thêm/sửa thương hiệu kèm upload logo, kiểm tra trùng tên, quản lý thùng rác & khôi phục.

7. **Quản lý Topping (Thạch / Trân châu / Kem Cheese)** *(Bổ sung)*
   - Đường dẫn: `http://127.0.0.1:8000/admin/toppings`
   - Chức năng: Phân trang, tìm kiếm, thêm/sửa/xóa các loại topping gọi thêm, thiết lập giá cộng thêm vào ly, upload ảnh topping và trạng thái còn hàng/hết hàng.

8. **Quản lý Mã khuyến mãi (Vouchers)** *(Bổ sung)*
   - Đường dẫn: `http://127.0.0.1:8000/admin/vouchers`
   - Chức năng: Phân trang, tìm kiếm theo mã/tên chương trình, tạo mã giảm giá theo `%` hoặc số tiền cố định, cài đặt đơn tối thiểu, mức giảm tối đa, thời gian hiệu lực, giới hạn lượt dùng và thanh tiến độ theo dõi lượt đã sử dụng.

9. **Quản lý Chi nhánh cửa hàng (Stores)** *(Bổ sung)*
   - Đường dẫn: `http://127.0.0.1:8000/admin/stores`
   - Chức năng: Phân trang, tìm kiếm, thêm/sửa thông tin quán (tên chi nhánh, địa chỉ, hotline, giờ mở cửa – đóng cửa, ảnh không gian quán), bật/tắt trạng thái mở cửa và thùng rác/khôi phục.

10. **Quản lý Banner Mobile App (Banners)** *(Bổ sung)*
    - Đường dẫn: `http://127.0.0.1:8000/admin/banners`
    - Chức năng: Phân trang, tìm kiếm, upload ảnh banner ngang 16:9 hiển thị trang chủ app di động, cấu hình điều hướng khi bấm vào banner (Voucher, Danh mục, Sản phẩm) và thứ tự sắp xếp.

11. **Quản lý Đánh giá đồ uống (Reviews)** *(Bổ sung)*
    - Đường dẫn: `http://127.0.0.1:8000/admin/reviews`
    - Chức năng: Phân trang, lọc theo số sao (1–5 sao), tìm theo tên món/khách hàng/nội dung bình luận, xem điểm đánh giá trung bình toàn quán, ẩn/hiện hoặc xóa đánh giá vi phạm.

---

## Chương 4. Backend (Hệ thống RESTful API)

Tất cả các API dưới đây được khai báo trong `routes/api.php` (tiền tố mặc định `/api`):

### 1. Thành viên (Users)
```php
// ==================== 4. USERS (NGƯỜI DÙNG) ====================
Route::get('/users', [UserController::class, 'index']);
Route::get('/users/trash', [UserController::class, 'trash']);
Route::get('/users/{id}', [UserController::class, 'show']);
Route::post('/users', [UserController::class, 'store']);
Route::put('/users/{id}', [UserController::class, 'update']);
Route::delete('/users/{id}', [UserController::class, 'destroy']);
Route::put('/users/{id}/restore', [UserController::class, 'restore']);
Route::post('/users/{id}/restore', [UserController::class, 'restore']);
Route::delete('/users/{id}/force', [UserController::class, 'forceDelete']);
Route::put('/users/{id}/toggle-lock', [UserController::class, 'toggleLock']);
Route::put('/users/{id}/change-role', [UserController::class, 'changeRole']);
```

### 2. Thương hiệu (Brands)
```php
// ==================== 2. BRANDS (THƯƠNG HIỆU) ====================
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{id}', [BrandController::class, 'show']);
Route::post('/brands', [BrandController::class, 'store']);
Route::put('/brands/{id}', [BrandController::class, 'update']);
Route::post('/brands/{id}', [BrandController::class, 'update']); // Hỗ trợ FormData POST có file
Route::delete('/brands/{id}', [BrandController::class, 'destroy']);
Route::put('/brands/{id}/restore', [BrandController::class, 'restore']);
Route::post('/brands/{id}/restore', [BrandController::class, 'restore']);
Route::delete('/brands/{id}/force', [BrandController::class, 'forceDelete']);
```

### 3. Danh mục (Categories)
```php
// ==================== 1. CATEGORIES (DANH MỤC) ====================
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}', [CategoryController::class, 'show']);
Route::get('/categories/{id}/children', [CategoryController::class, 'children']);
Route::get('/categories/{id}/parent', [CategoryController::class, 'parent']);
Route::post('/categories', [CategoryController::class, 'store']);
Route::put('/categories/{id}', [CategoryController::class, 'update']);
Route::post('/categories/{id}', [CategoryController::class, 'update']); // Hỗ trợ FormData POST có file
Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);
Route::put('/categories/{id}/restore', [CategoryController::class, 'restore']);
Route::post('/categories/{id}/restore', [CategoryController::class, 'restore']);
Route::delete('/categories/{id}/force', [CategoryController::class, 'forceDelete']);
```

### 4. Sản phẩm (Products)
```php
// ==================== 3. PRODUCTS (SẢN PHẨM) ====================
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/trash', [ProductController::class, 'trash']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/newProducts/{limit?}', [ProductController::class, 'getNewProducts']);
Route::get('/saleProducts/{limit?}', [ProductController::class, 'getSaleProducts']);
Route::get('/hotProducts/{limit?}', [ProductController::class, 'getHotProducts']);

Route::post('/products', [ProductController::class, 'store']);
Route::put('/products/{id}', [ProductController::class, 'update']);
Route::post('/products/{id}', [ProductController::class, 'update']); // Hỗ trợ FormData POST có file
Route::delete('/products/{id}', [ProductController::class, 'destroy']);
Route::put('/products/{id}/restore', [ProductController::class, 'restore']);
Route::post('/products/{id}/restore', [ProductController::class, 'restore']);
Route::delete('/products/{id}/force', [ProductController::class, 'forceDestroy']);
```

### 5. Đơn hàng & Chi tiết đơn hàng (Orders & Order Details)
```php
// ==================== 5. ORDERS & ORDER DETAILS (ĐƠN HÀNG) ====================
Route::get('/orders', [OrderController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/my', [OrderController::class, 'myOrders'])->middleware('auth:sanctum');
Route::patch('/orders/{id}/cancel', [OrderController::class, 'cancel'])->middleware('auth:sanctum');
Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::put('/orders/{id}', [OrderController::class, 'update']);
Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);
Route::delete('/orders/{id}', [OrderController::class, 'destroy']);

// Chi tiết đơn hàng
Route::get('/order-details', [OrderDetailController::class, 'index']);
Route::post('/order-details', [OrderDetailController::class, 'store']);
Route::get('/order-details/{id}', [OrderDetailController::class, 'show']);
Route::put('/order-details/{id}', [OrderDetailController::class, 'update']);
Route::delete('/order-details/{id}', [OrderDetailController::class, 'destroy']);
```

### 6. Xác thực người dùng (Authentication) *(Bổ sung)*
```php
// ==================== AUTHENTICATION ====================
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'profile']);
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
});
```

### 7. Thống kê Dashboard (Dashboard Analytics) *(Bổ sung)*
```php
// ==================== DASHBOARD STATS ====================
Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
```

### 8. Topping (Thạch / Trân châu / Kem Cheese) *(Bổ sung)*
```php
// ==================== 6. TOPPINGS (THẠCH / TRÂN CHÂU / KEM) ====================
Route::get('/toppings', [ToppingController::class, 'index']);
Route::get('/toppings/{id}', [ToppingController::class, 'show']);
Route::post('/toppings', [ToppingController::class, 'store']);
Route::put('/toppings/{id}', [ToppingController::class, 'update']);
Route::post('/toppings/{id}', [ToppingController::class, 'update']); // Hỗ trợ FormData POST có file
Route::delete('/toppings/{id}', [ToppingController::class, 'destroy']);
```

### 9. Mã giảm giá (Vouchers) *(Bổ sung)*
```php
// ==================== 7. VOUCHERS (MÃ GIẢM GIÁ / KHUYẾN MÃI) ====================
Route::get('/vouchers', [VoucherController::class, 'index']);
Route::post('/vouchers/apply', [VoucherController::class, 'apply']);
Route::get('/vouchers/{id}', [VoucherController::class, 'show']);
Route::post('/vouchers', [VoucherController::class, 'store']);
Route::put('/vouchers/{id}', [VoucherController::class, 'update']);
Route::delete('/vouchers/{id}', [VoucherController::class, 'destroy']);
```

### 10. Chi nhánh cửa hàng (Stores) *(Bổ sung)*
```php
// ==================== 8. STORES (CHI NHÁNH QUÁN CÀ PHÊ & TRÀ SỮA) ====================
Route::get('/stores', [StoreController::class, 'index']);
Route::post('/stores', [StoreController::class, 'store']);
Route::put('/stores/{id}', [StoreController::class, 'update']);
Route::post('/stores/{id}', [StoreController::class, 'update']);
Route::delete('/stores/{id}', [StoreController::class, 'destroy']);
Route::put('/stores/{id}/restore', [StoreController::class, 'restore']);
Route::post('/stores/{id}/restore', [StoreController::class, 'restore']);
Route::delete('/stores/{id}/force', [StoreController::class, 'forceDelete']);
```

### 11. Banner Mobile App (Banners) *(Bổ sung)*
```php
// ==================== 9. BANNERS (BANNER QUẢNG CÁO APP) ====================
Route::get('/banners', [BannerController::class, 'index']);
Route::post('/banners', [BannerController::class, 'store']);
Route::put('/banners/{id}', [BannerController::class, 'update']);
Route::post('/banners/{id}', [BannerController::class, 'update']);
Route::delete('/banners/{id}', [BannerController::class, 'destroy']);
```

### 12. Đánh giá đồ uống (Reviews) *(Bổ sung)*
```php
// ==================== 10. REVIEWS (ĐÁNH GIÁ ĐỒ UỐNG) ====================
Route::get('/reviews', [ReviewController::class, 'index']);
Route::post('/reviews', [ReviewController::class, 'store']);
Route::patch('/reviews/{id}/toggle', [ReviewController::class, 'toggleStatus']);
Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);
```

### 13. Tổng hợp các quy tắc nghiệp vụ xử lý phía Backend
- **Chống trùng dữ liệu:** Không cho phép trùng tên (`unique`) đối với Sản phẩm (`products.name`), Danh mục (`categories.name`), Thương hiệu (`brands.name`), Topping (`toppings.name`), Chi nhánh (`stores.name`) và Mã khuyến mãi (`vouchers.code`).
- **Ràng buộc giá bán:** Giá khuyến mãi (`sale_price`) nếu nhập bắt buộc phải nhỏ hơn giá niêm yết (`lt:price`).
- **Tính tiền & Tồn kho an toàn (Database Transaction + Row Locking):**
  - Khi đặt hàng (`POST /api/orders`), server khóa dòng sản phẩm (`lockForUpdate()`) để kiểm tra tồn kho thực tế và trừ kho.
  - Tự động tính giá Size L (`+ size_up_price` đối với món có `is_customizable = true`), cộng tiền danh sách Topping, áp dụng `shipping_fee = 0` nếu nhận tại quầy (`pickup`).
  - Xác thực điều kiện Voucher trực tiếp trên server (trạng thái, thời hạn, đơn tối thiểu, giới hạn lượt dùng), tự động tính `discount_amount` và tăng `used_count`.
  - Khi hủy đơn (`status = 4`), hệ thống tự động hoàn lại tồn kho sản phẩm và hoàn lại lượt sử dụng Voucher.
- **Phân trang đồng bộ:** Mọi API lấy danh sách (`index`, `myOrders`, `trash`) đều hỗ trợ phân trang `paginate($perPage)` kèm metadata (`current_page`, `last_page`, `per_page`, `total`).
