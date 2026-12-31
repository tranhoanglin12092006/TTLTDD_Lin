<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->string('size', 30)->default('M')->change();
            $table->string('sugar_level', 60)->default('100%')->change();
            $table->string('ice_level', 60)->default('100%')->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_details', function (Blueprint $table) {
            $table->string('size', 20)->default('M')->change();
            $table->string('sugar_level', 20)->default('100%')->change();
            $table->string('ice_level', 20)->default('100%')->change();
        });
    }
};
