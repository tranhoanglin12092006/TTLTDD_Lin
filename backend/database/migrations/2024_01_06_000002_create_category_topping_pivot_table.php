<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_topping_pivot')) {
            Schema::create('category_topping_pivot', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->foreignId('topping_id')->constrained('toppings')->cascadeOnDelete();
                $table->unique(['category_id', 'topping_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_topping_pivot');
    }
};
