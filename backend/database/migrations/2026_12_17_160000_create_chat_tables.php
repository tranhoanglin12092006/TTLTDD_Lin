<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('chat_conversations')) {
            Schema::create('chat_conversations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('status', ['bot', 'waiting_staff', 'resolved'])->default('bot');
                $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('unread_count')->default(0);
                $table->string('handoff_summary', 500)->nullable();
                $table->timestamps();
                $table->index(['status', 'updated_at']);
            });
        }

        if (!Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
                $table->enum('role', ['user', 'assistant', 'staff']);
                $table->text('content');
                $table->boolean('handoff')->default(false);
                $table->json('product_ids')->nullable();
                $table->timestamps();
                $table->index(['conversation_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
    }
};
