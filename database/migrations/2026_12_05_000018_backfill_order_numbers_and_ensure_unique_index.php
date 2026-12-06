<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('orders')) {
            return;
        }

        // Safely backfill any legacy orders missing an order_number
        $ordersWithoutNumber = DB::table('orders')
            ->whereNull('order_number')
            ->orWhere('order_number', '')
            ->orderBy('id')
            ->get(['id', 'created_at']);

        foreach ($ordersWithoutNumber as $row) {
            $datePart = $row->created_at
                ? date('Ymd', strtotime((string) $row->created_at))
                : date('Ymd');

            $sequence = (int) $row->id;
            do {
                $candidate = sprintf('KA-%s-%06d', $datePart, $sequence);
                $exists = DB::table('orders')->where('order_number', $candidate)->exists();
                $sequence++;
            } while ($exists);

            DB::table('orders')
                ->where('id', $row->id)
                ->update(['order_number' => $candidate]);
        }

        // Ensure unique index exists on orders.order_number
        if (!Schema::hasIndex('orders', ['order_number'], 'unique')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unique('order_number', 'orders_order_number_unique');
            });
        }
    }

    public function down(): void
    {
        // Additive data backfill migration: do not drop existing unique index or backfilled order numbers.
    }
};
