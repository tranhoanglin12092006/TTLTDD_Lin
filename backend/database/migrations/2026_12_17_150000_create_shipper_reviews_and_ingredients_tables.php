<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('shipper_reviews')) {
            Schema::create('shipper_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipper_id')->constrained('shippers')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'order_id']);
            });
        }

        if (!Schema::hasTable('ingredients')) {
            Schema::create('ingredients', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('unit', 30)->default('kg');
                $table->decimal('stock', 10, 2)->default(0);
                $table->decimal('min_threshold', 10, 2)->default(5);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shipper_reviews');
        Schema::dropIfExists('ingredients');
    }
};
