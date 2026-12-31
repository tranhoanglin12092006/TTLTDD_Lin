<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bảng Chi nhánh quán (Stores)
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('address');
            $table->string('phone', 20)->nullable();
            $table->string('open_time', 10)->default('07:00');
            $table->string('close_time', 10)->default('22:30');
            $table->string('image')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Bảng Banner quảng cáo trên Mobile App (Banners)
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image')->nullable();
            $table->enum('link_type', ['none', 'product', 'category', 'voucher'])->default('none');
            $table->string('link_value')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // 3. Bảng Đánh giá đồ uống (Reviews)
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // 4. Bổ sung thuộc tính F&B vào bảng Products
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'size_up_price')) {
                $table->decimal('size_up_price', 10, 2)->default(6000)->after('sale_price');
            }
            if (!Schema::hasColumn('products', 'is_customizable')) {
                $table->boolean('is_customizable')->default(true)->after('size_up_price');
            }
            if (!Schema::hasColumn('products', 'is_best_seller')) {
                $table->boolean('is_best_seller')->default(false)->after('is_customizable');
            }
        });

        // 5. Liên kết chi nhánh vào bảng Orders
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'store_id')) {
                $table->foreignId('store_id')->nullable()->after('user_id')->constrained('stores')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'store_id')) {
                $table->dropForeign(['store_id']);
                $table->dropColumn('store_id');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['size_up_price', 'is_customizable', 'is_best_seller']);
        });

        Schema::dropIfExists('reviews');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('stores');
    }
};
