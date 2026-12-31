# Brew Atelier — Hệ Thống Quản Trị (Admin) & Ứng Dụng Shipper Chuỗi Cà Phê & Trà Sữa

## 1. Tổng Quan Kiến Trúc & Công Nghệ
- **Backend API & Web Server:** Laravel 11 (PHP 8.2+), Laravel Sanctum (Token Auth + RBAC `role:admin,branch_manager,staff,shipper,member`).
- **Cơ sở dữ liệu:** MySQL (`thltdd_tranhoanglin`) với 29 bảng nghiệp vụ đầy đủ (Sản phẩm, Size S/M/L, Tồn kho theo chi nhánh, Topping, Chi nhánh + Tọa độ + Bán kính giao, Nhân viên, Shipper + GPS Log, Đơn hàng 10 trạng thái + Lịch sử, Điều phối 60s lock transaction, Giao thất bại, Thu nhập Shipper, Đối soát COD, Thanh toán, Voucher Usage, Khách hàng & Điểm tích lũy, Thông báo, Cấu hình hệ thống, Audit Log, Lịch sử đăng nhập).
- **Admin Web Portal (`/admin`):** Vue 3 + Tailwind CSS + Dark/Light Mode + Live Coordinate Radar Map + Bảng/Kanban 10 trạng thái + POS Tạo đơn tại quầy + Xuất Excel CSV (UTF-8 BOM).
- **Shipper Web App Responsive (`/shipper`):** Mobile-first Web App (max-width 480px), nhận thông báo đơn mới kèm âm thanh Web Audio API, đếm ngược 60s nhận/từ chối đơn, quy trình `Lấy hàng → Đang giao → Giao thành công / Báo lỗi`, cập nhật GPS, xem Thu nhập & Công nợ COD.

---

## 2. Hướng Dẫn Chạy Hệ Thống
```bash
cd D:\THLTDD_TranHoangLin\backend
php artisan migrate
php artisan db:seed --class=FullFbDispatchSeeder
php artisan serve --host=127.0.0.1 --port=8000
```
- **Trang Quản Trị (Admin):** `http://127.0.0.1:8000/admin`
- **Ứng Dụng Shipper (Mobile Web):** `http://127.0.0.1:8000/shipper`

---

## 3. Danh Sách Tài Khoản Demo
| Vai trò | Email | SĐT | Mật khẩu | Quyền hạn |
|---|---|---|---|---|
| **Admin** | `admin@gmail.com` | `0901234567` | `admin123` | Toàn quyền hệ thống |
| **Quản lý chi nhánh Q1** | `manager.q1@gmail.com` | `0902000001` | `123456` | Quản lý đơn & nhân sự Chi nhánh Q1 |
| **Nhân viên Pha chế** | `barista.q1@gmail.com` | `0902000002` | `123456` | Xử lý đơn, bật/tắt món |
| **Shipper 1 (Q1 - Rảnh)** | `shipper1@gmail.com` | `0931000001` | `123456` | Nhận đơn Q1, giao hàng, xem thu nhập & COD |
| **Shipper 2 (Q1 - Bận)** | `shipper2@gmail.com` | `0931000002` | `123456` | Nhận đơn Q1 |
| **Shipper 3 (Thủ Đức - Rảnh)** | `shipper3@gmail.com` | `0931000003` | `123456` | Nhận đơn Thủ Đức |
| **Khách hàng Vàng** | `linhdan@gmail.com` | `0912345678` | `123456` | Khách hàng thành viên mẫu |

---

## 4. Nhóm API Chính
- **Auth & RBAC:** `POST /api/auth/login`, `POST /api/auth/logout`, `POST /api/auth/refresh`, `POST /api/auth/change-password`, `GET /api/auth/login-histories`
- **Sản phẩm, Chi nhánh, Topping, Voucher:** `GET/POST/PUT/DELETE /api/products|categories|brands|toppings|vouchers|stores|banners|reviews`, `PATCH /api/branches/{storeId}/stock`
- **Đơn hàng & Vòng đời:** `GET/POST /api/orders`, `PATCH /api/orders/{id}/lifecycle`, `POST /api/orders/{id}/refund`
- **Điều phối Giao hàng:** `GET /api/dispatch/board`, `POST /api/dispatch/{orderId}/assign`, `POST /api/dispatch/{orderId}/reassign`, `POST /api/dispatch/{orderId}/resolve-failure`, `POST /api/dispatch/tick`
- **Shipper App (middleware `auth:sanctum` + `role:shipper,admin`):**
  - `GET /api/shipper/dashboard`, `PATCH /api/shipper/work-status`, `POST /api/shipper/location`
  - `POST /api/shipper/assignments/{id}/accept`, `POST /api/shipper/assignments/{id}/reject`
  - `GET /api/shipper/orders`, `PATCH /api/shipper/orders/{id}/progress`, `POST /api/shipper/orders/{id}/fail`
  - `GET /api/shipper/earnings`, `GET /api/shipper/cod`, `GET /api/shipper/reviews`, `GET /api/shipper/notifications`
- **Đối soát COD, Khách hàng, Báo cáo, Cài đặt:**
  - `GET /api/cod-settlements`, `POST /api/cod-settlements/{id}/confirm`
  - `GET /api/customers`, `GET /api/customers/{id}`, `POST /api/customers/{id}/adjust-points`
  - `GET /api/reports/overview`, `GET /api/reports/export?type=orders|products|shippers`
  - `GET/PUT /api/settings`, `GET /api/audit-logs`

---

## 5. Kịch Bản Test Cases Kiểm Thử Nghiệp Vụ (10 Quy Tắc Vàng)
1. **Snapshot giá & tính tiền ở Backend:** Tạo đơn POS hoặc API `POST /api/orders` -> giá món/size/topping/ship/voucher đều tính từ DB server, lưu snapshot vào `order_details.price`. Đổi giá sản phẩm sau đó không làm thay đổi đơn cũ.
2. **RBAC phân quyền:** Gọi `GET /api/shipper/dashboard` bằng token của `branch_manager` -> trả HTTP `403`. Gọi bằng token `shipper1@brew.vn` -> trả HTTP `200`.
3. **Chống 2 Shipper nhận cùng 1 đơn (Lock Transaction):** Khi Shipper 1 đã `accept` assignment -> cùng assignment/đơn đó Shipper khác gọi `accept` -> trả HTTP `422` (`Lời mời nhận đơn đã hết hạn hoặc không còn khả dụng` / `Đơn này đã có shipper khác nhận trước`).
4. **Giới hạn tối đa 3 đơn đồng thời & Nghỉ ca:** Shipper đang giữ đơn chưa giao xong không thể chuyển sang `offline` (`422`); giữ đủ 3 đơn không nhận thêm được đơn thứ 4 (`422`).
5. **Tự động điều phối & xoay vòng 60s:** Khi đơn giao hàng chuyển `ready` (chế độ `auto`), hệ thống tạo offer 60s cho shipper rảnh gần nhất; bấm "Xoay Offer 60s" (`POST /api/dispatch/tick`) để chuyển tiếp offer hết hạn và tự hủy đơn online chưa thanh toán quá 15 phút.
6. **Xử lý giao thất bại & đổi shipper giữa chừng:** Shipper báo thất bại -> đơn về trạng thái `failed` kèm cảnh báo Admin -> Admin bấm "Cho giao lại" hoặc "Hủy đơn". Đổi shipper giữa chừng bắt buộc nhập lý do và lưu vào `audit_logs`.
7. **Tích điểm & Hoàn tiền:** Khi đơn chuyển `completed` -> tự động cộng `floor(total / 10000)` điểm vào `users.loyalty_points` và nâng hạng Đồng/Bạc/Vàng/Kim cương. Khi hoàn tiền (`POST /api/orders/{id}/refund`) -> trừ lại điểm đã cộng.
8. **Đối soát COD Shipper:** Shipper hoàn tất giao đơn COD -> tự động cộng vào `cod_settlements` ngày hôm nay -> Admin mở tab `/admin/cod` xác nhận thu tiền mặt -> `balance_due` giảm về `0` và chuyển `settled`.
