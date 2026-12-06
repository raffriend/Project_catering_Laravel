<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1️⃣ Add delivery method column
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'metode_penyerahan')) {
                $table->string('metode_penyerahan')
                    ->nullable()
                    ->after('order_type');
            }
        });

        // 2️⃣ Map legacy status values to new set
        DB::table('orders')->where('status', 'masuk')
            ->update(['status' => 'menunggu_konfirmasi']);
        DB::table('orders')->where('status', 'dikirim')
            ->update(['status' => 'sedang_diantar']);

        // 3️⃣ History table for status changes
        if (!Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')
                    ->constrained('orders')
                    ->onDelete('cascade');
                $table->foreignId('changed_by')
                    ->nullable()
                    ->constrained('users')
                    ->onDelete('set null');
                $table->string('previous_status')->nullable();
                $table->string('new_status');
                $table->text('note')->nullable();
                $table->timestamp('changed_at')
                    ->useCurrent();
            });
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('metode_penyerahan');
        });

        // Reverse mapping (only for rows that exactly match the new values)
        DB::table('orders')->where('status', 'menunggu_konfirmasi')
            ->update(['status' => 'masuk']);
        DB::table('orders')->where('status', 'sedang_diantar')
            ->update(['status' => 'dikirim']);
    }
};
