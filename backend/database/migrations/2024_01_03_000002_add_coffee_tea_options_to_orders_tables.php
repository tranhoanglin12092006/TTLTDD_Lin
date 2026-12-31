<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Bổ sung các trường chuyên biệt cho Đơn hàng đồ uống
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'order_type')) {
                $table->enum('order_type', ['delivery', 'pickup'])->default('delivery')->after('payment_method');
            }
            if (!Schema::hasColumn('orders', 'voucher_code')) {
                $table->string('voucher_code')->nullable()->after('order_type');
            }
            if (!Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('voucher_code');
            }
            if (!Schema::hasColumn('orders', 'shipping_fee')) {
                $table->decimal('shipping_fee', 15, 2)->default(0)->after('discount_amount');
            }
            if (!Schema::hasColumn('orders', 'note')) {
                $table->text('note')->nullable()->after('shipping_fee');
            }
        });

        // 2. Bổ sung Customization cho ly cà phê / trà sữa trong Chi tiết đơn
        Schema::table('order_details', function (Blueprint $table) {
            if (!Schema::hasColumn('order_details', 'size')) {
                $table->string('size', 10)->default('M')->after('price'); // S, M, L
            }
            if (!Schema::hasColumn('order_details', 'sugar_level')) {
                $table->string('sugar_level', 20)->default('100%')->after('size'); // 0%, 30%, 50%, 70%, 100%
            }
            if (!Schema::hasColumn('order_details', 'ice_level')) {
                $table->string('ice_level', 20)->default('100%')->after('sugar_level'); // Nóng, 0%, 30%, 50%, 70%, 100%
            }
            if (!Schema::hasColumn('order_details', 'toppings')) {
                $table->json('toppings')->nullable()->after('ice_level'); // mảng topping và giá
            }
            if (!Schema::hasColumn('order_details', 'note')) {
                $table->text('note')->nullable()->after('toppings'); // vd: ít ngọt, nhiều đá
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'voucher_code', 'discount_amount', 'shipping_fee', 'note']);
        });

        Schema::table('order_details', function (Blueprint $table) {
            $table->dropColumn(['size', 'sugar_level', 'ice_level', 'toppings', 'note']);
        });
    }
};
