<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reminder_logs')) {
            Schema::create('reminder_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('reminder_type', 60);
                $table->string('reminder_key', 100);
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->unique(['order_id', 'user_id', 'reminder_key'], 'reminder_logs_unique_dispatch');
                $table->index(['reminder_type', 'sent_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
