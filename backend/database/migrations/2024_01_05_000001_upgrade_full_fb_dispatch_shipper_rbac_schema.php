<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng Roles (Phân quyền RBAC)
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug', 50)->unique();
                $table->string('description')->nullable();
                $table->json('permissions')->nullable();
                $table->timestamps();
            });
        }

        // 2. Mở rộng bảng Stores (Chi nhánh: tọa độ, bán kính giao hàng, giờ mở cửa từng ngày)
        Schema::table('stores', function (Blueprint $table) {
            if (!Schema::hasColumn('stores', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('address');
            }
            if (!Schema::hasColumn('stores', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('stores', 'delivery_radius_km')) {
                $table->decimal('delivery_radius_km', 5, 2)->default(5.00)->after('longitude');
            }
            if (!Schema::hasColumn('stores', 'opening_hours')) {
                $table->json('opening_hours')->nullable()->after('close_time');
            }
        });

        // 3. Mở rộng bảng Users (RBAC đa vai trò, chi nhánh, tích điểm & hạng thành viên)
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('member')->change();
            if (!Schema::hasColumn('users', 'role_id')) {
                $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('role_id')->constrained('stores')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable()->after('address');
            }
            if (!Schema::hasColumn('users', 'loyalty_points')) {
                $table->integer('loyalty_points')->default(0)->after('status');
            }
            if (!Schema::hasColumn('users', 'loyalty_tier')) {
                $table->string('loyalty_tier', 20)->default('bronze')->after('loyalty_points');
            }
            if (!Schema::hasColumn('users', 'total_spent')) {
                $table->decimal('total_spent', 15, 2)->default(0)->after('loyalty_tier');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('total_spent');
            }
        });

        // 4. Lịch sử đăng nhập
        if (!Schema::hasTable('login_histories')) {
            Schema::create('login_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('email')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('status', 20)->default('success');
                $table->timestamp('logged_in_at')->useCurrent();
            });
        }

        // 5. Mở rộng Categories (thứ tự hiển thị)
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('image');
            }
        });

        // 6. Mở rộng Products (nhiều ảnh, nhãn mới, nóng/lạnh, giới hạn topping)
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'images')) {
                $table->json('images')->nullable()->after('image');
            }
            if (!Schema::hasColumn('products', 'max_toppings')) {
                $table->integer('max_toppings')->default(5)->after('is_best_seller');
            }
            if (!Schema::hasColumn('products', 'is_new')) {
                $table->boolean('is_new')->default(false)->after('max_toppings');
            }
            if (!Schema::hasColumn('products', 'allow_hot')) {
                $table->boolean('allow_hot')->default(true)->after('is_new');
            }
            if (!Schema::hasColumn('products', 'allow_cold')) {
                $table->boolean('allow_cold')->default(true)->after('allow_hot');
            }
        });

        // 7. Bảng Product Sizes (Giá theo Size S / M / L riêng từng món)
        if (!Schema::hasTable('product_sizes')) {
            Schema::create('product_sizes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('size_code', 10); // S, M, L
                $table->decimal('price', 15, 2);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->unique(['product_id', 'size_code']);
            });
        }

        // 8. Bảng Product Toppings (Nhóm topping được phép gắn vào từng món)
        if (!Schema::hasTable('product_toppings')) {
            Schema::create('product_toppings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('topping_id')->constrained('toppings')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['product_id', 'topping_id']);
            });
        }

        // 9. Bảng Branch Product Stocks & Branch Topping Stocks (Bật/tắt còn hàng theo chi nhánh)
        if (!Schema::hasTable('branch_product_stocks')) {
            Schema::create('branch_product_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->boolean('is_available')->default(true);
                $table->integer('stock')->default(100);
                $table->timestamps();
                $table->unique(['store_id', 'product_id']);
            });
        }

        if (!Schema::hasTable('branch_topping_stocks')) {
            Schema::create('branch_topping_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('topping_id')->constrained('toppings')->cascadeOnDelete();
                $table->boolean('is_available')->default(true);
                $table->timestamps();
                $table->unique(['store_id', 'topping_id']);
            });
        }

        // 10. Hồ sơ nhân viên quầy/quản lý chi nhánh
        if (!Schema::hasTable('staff_profiles')) {
            Schema::create('staff_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $table->string('cccd', 20)->nullable()->unique();
                $table->string('avatar')->nullable();
                $table->string('position', 100)->default('Barista');
                $table->decimal('salary', 15, 2)->default(0);
                $table->date('hired_at')->nullable();
                $table->string('status', 20)->default('active'); // active, inactive, locked
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 11. Hồ sơ Shipper & Trạng thái làm việc + GPS
        if (!Schema::hasTable('shippers')) {
            Schema::create('shippers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $table->string('cccd', 20)->nullable()->unique();
                $table->string('avatar')->nullable();
                $table->string('vehicle_type', 50)->default('Xe máy');
                $table->string('license_plate', 30)->nullable();
                $table->string('work_status', 20)->default('offline')->index(); // idle, busy, offline, locked
                $table->date('hired_at')->nullable();
                $table->decimal('base_commission', 15, 2)->default(15000);
                $table->decimal('rating_avg', 3, 2)->default(5.00);
                $table->integer('total_deliveries')->default(0);
                $table->integer('consecutive_rejects')->default(0);
                $table->decimal('current_lat', 10, 7)->nullable();
                $table->decimal('current_lng', 10, 7)->nullable();
                $table->timestamp('last_location_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // 12. Lịch sử vị trí GPS của Shipper
        if (!Schema::hasTable('shipper_locations')) {
            Schema::create('shipper_locations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipper_id')->constrained('shippers')->cascadeOnDelete();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->timestamp('recorded_at')->useCurrent();
                $table->index(['shipper_id', 'recorded_at']);
            });
        }

        // 13. Mở rộng bảng Orders (vòng đời đầy đủ, shipper, thanh toán, tọa độ, POS)
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'shipper_id')) {
                $table->foreignId('shipper_id')->nullable()->after('store_id')->constrained('shippers')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'lifecycle_status')) {
                $table->string('lifecycle_status', 30)->default('pending')->index()->after('status');
            }
            if (!Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid')->after('payment_method');
            }
            if (!Schema::hasColumn('orders', 'payment_expired_at')) {
                $table->timestamp('payment_expired_at')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('orders', 'customer_lat')) {
                $table->decimal('customer_lat', 10, 7)->nullable()->after('address');
            }
            if (!Schema::hasColumn('orders', 'customer_lng')) {
                $table->decimal('customer_lng', 10, 7)->nullable()->after('customer_lat');
            }
            if (!Schema::hasColumn('orders', 'delivery_distance_km')) {
                $table->decimal('delivery_distance_km', 6, 2)->default(0)->after('shipping_fee');
            }
            if (!Schema::hasColumn('orders', 'shipper_earning')) {
                $table->decimal('shipper_earning', 15, 2)->default(0)->after('delivery_distance_km');
            }
            if (!Schema::hasColumn('orders', 'cancel_reason')) {
                $table->string('cancel_reason')->nullable()->after('note');
            }
            if (!Schema::hasColumn('orders', 'is_manual_pos')) {
                $table->boolean('is_manual_pos')->default(false)->after('order_type');
            }
            if (!Schema::hasColumn('orders', 'points_earned')) {
                $table->integer('points_earned')->default(0)->after('total_amount');
            }
            if (!Schema::hasColumn('orders', 'points_awarded')) {
                $table->boolean('points_awarded')->default(false)->after('points_earned');
            }
            if (!Schema::hasColumn('orders', 'ready_at')) {
                $table->timestamp('ready_at')->nullable()->after('updated_at');
            }
            if (!Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable()->after('ready_at');
            }
        });

        // 14. Lịch sử thay đổi trạng thái đơn hàng
        if (!Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->text('note')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['order_id', 'created_at']);
            });
        }

        // 15. Điều phối đơn cho Shipper (Gán thủ công / Tự động 60s)
        if (!Schema::hasTable('delivery_assignments')) {
            Schema::create('delivery_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('shipper_id')->constrained('shippers')->cascadeOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('assign_type', 20)->default('manual'); // manual, auto
                $table->string('status', 20)->default('offered')->index(); // offered, accepted, rejected, expired, reassigned, picked_up, delivering, completed, failed
                $table->timestamp('offered_at')->useCurrent();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->string('reject_reason')->nullable();
                $table->string('proof_image')->nullable();
                $table->string('delivery_otp', 10)->nullable();
                $table->timestamps();
                $table->index(['order_id', 'status']);
            });
        }

        // 16. Đơn giao thất bại
        if (!Schema::hasTable('delivery_failures')) {
            Schema::create('delivery_failures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('shipper_id')->nullable()->constrained('shippers')->nullOnDelete();
                $table->string('reason_code', 50); // unreachable, customer_refused, wrong_address, other
                $table->text('note')->nullable();
                $table->string('evidence_image')->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('resolution')->nullable();
                $table->timestamps();
            });
        }

        // 17. Thu nhập Shipper theo từng đơn
        if (!Schema::hasTable('shipper_earnings')) {
            Schema::create('shipper_earnings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipper_id')->constrained('shippers')->cascadeOnDelete();
                $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
                $table->decimal('base_fee', 15, 2)->default(0);
                $table->decimal('distance_bonus', 15, 2)->default(0);
                $table->decimal('peak_bonus', 15, 2)->default(0);
                $table->decimal('total_earning', 15, 2)->default(0);
                $table->string('status', 20)->default('earned'); // earned, adjusted, cancelled
                $table->timestamps();
            });
        }

        // 18. Đối soát COD với Shipper
        if (!Schema::hasTable('cod_settlements')) {
            Schema::create('cod_settlements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipper_id')->constrained('shippers')->cascadeOnDelete();
                $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $table->date('settlement_date');
                $table->decimal('total_cod_collected', 15, 2)->default(0);
                $table->decimal('total_settled', 15, 2)->default(0);
                $table->decimal('balance_due', 15, 2)->default(0);
                $table->string('status', 20)->default('pending'); // pending, settled
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        // 19. Giao dịch thanh toán
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('method', 50); // cod, qr, bank_transfer, momo, vnpay
                $table->decimal('amount', 15, 2)->default(0);
                $table->string('transaction_code')->nullable();
                $table->string('status', 20)->default('pending'); // pending, paid, failed, refunded
                $table->timestamp('paid_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        // 20. Lịch sử sử dụng Voucher (chống dùng quá lượt mỗi khách, theo dõi doanh thu voucher)
        if (!Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->decimal('discount_amount', 15, 2)->default(0);
                $table->timestamp('used_at')->useCurrent();
            });
        }

        // 21. Giao dịch tích điểm thành viên
        if (!Schema::hasTable('loyalty_transactions')) {
            Schema::create('loyalty_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->integer('points_change');
                $table->string('type', 20); // earn, redeem, adjust, refund
                $table->string('reason')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 22. Thông báo hệ thống (Admin & Shipper)
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('body')->nullable();
                $table->string('type', 50)->default('system'); // dispatch, order, cod, system
                $table->json('data')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamps();
                $table->index(['user_id', 'is_read']);
            });
        }

        // 23. Cài đặt hệ thống (phí ship, dispatch mode, tích điểm...)
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->string('group', 50)->default('general');
                $table->string('label')->nullable();
                $table->timestamps();
            });
        }

        // 24. Audit Log (Nhật ký thao tác hệ thống)
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 100);
                $table->string('target_type', 100)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['target_type', 'target_id']);
            });
        }

        // 25. Bổ sung trường phản hồi đánh giá & đánh giá shipper vào Reviews
        Schema::table('reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('reviews', 'shipper_id')) {
                $table->foreignId('shipper_id')->nullable()->after('order_id')->constrained('shippers')->nullOnDelete();
            }
            if (!Schema::hasColumn('reviews', 'shipper_rating')) {
                $table->unsignedTinyInteger('shipper_rating')->nullable()->after('rating');
            }
            if (!Schema::hasColumn('reviews', 'admin_reply')) {
                $table->text('admin_reply')->nullable()->after('comment');
            }
            if (!Schema::hasColumn('reviews', 'replied_at')) {
                $table->timestamp('replied_at')->nullable()->after('admin_reply');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            foreach (['shipper_id', 'shipper_rating', 'admin_reply', 'replied_at'] as $col) {
                if (Schema::hasColumn('reviews', $col)) {
                    if ($col === 'shipper_id') $table->dropForeign(['shipper_id']);
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('cod_settlements');
        Schema::dropIfExists('shipper_earnings');
        Schema::dropIfExists('delivery_failures');
        Schema::dropIfExists('delivery_assignments');
        Schema::dropIfExists('order_status_histories');

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'shipper_id')) {
                $table->dropForeign(['shipper_id']);
            }
            $cols = ['shipper_id', 'lifecycle_status', 'payment_status', 'payment_expired_at', 'customer_lat', 'customer_lng', 'delivery_distance_km', 'shipper_earning', 'cancel_reason', 'is_manual_pos', 'points_earned', 'points_awarded', 'ready_at', 'delivered_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('shipper_locations');
        Schema::dropIfExists('shippers');
        Schema::dropIfExists('staff_profiles');
        Schema::dropIfExists('branch_topping_stocks');
        Schema::dropIfExists('branch_product_stocks');
        Schema::dropIfExists('product_toppings');
        Schema::dropIfExists('product_sizes');

        Schema::table('products', function (Blueprint $table) {
            foreach (['images', 'max_toppings', 'is_new', 'allow_hot', 'allow_cold'] as $col) {
                if (Schema::hasColumn('products', $col)) $table->dropColumn($col);
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'sort_order')) $table->dropColumn('sort_order');
        });

        Schema::dropIfExists('login_histories');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role_id')) $table->dropForeign(['role_id']);
            if (Schema::hasColumn('users', 'store_id')) $table->dropForeign(['store_id']);
            foreach (['role_id', 'store_id', 'avatar', 'loyalty_points', 'loyalty_tier', 'total_spent', 'last_login_at'] as $col) {
                if (Schema::hasColumn('users', $col)) $table->dropColumn($col);
            }
        });

        Schema::table('stores', function (Blueprint $table) {
            foreach (['latitude', 'longitude', 'delivery_radius_km', 'opening_hours'] as $col) {
                if (Schema::hasColumn('stores', $col)) $table->dropColumn($col);
            }
        });

        Schema::dropIfExists('roles');
    }
};
