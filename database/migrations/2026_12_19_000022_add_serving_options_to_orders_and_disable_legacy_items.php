<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'serving_type')) {
                    $table->string('serving_type', 40)->nullable()->after('order_type');
                }
                if (!Schema::hasColumn('orders', 'lauk_count')) {
                    $table->unsignedTinyInteger('lauk_count')->nullable()->after('serving_type');
                }
                if (!Schema::hasColumn('orders', 'include_drink')) {
                    $table->boolean('include_drink')->default(false)->after('lauk_count');
                }
            });
        }

        // Nonaktifkan menu rumah makan/paket lama (ID 1-8) secara aman tanpa menghapus record
        if (Schema::hasTable('menus')) {
            DB::table('menus')
                ->whereIn('id', [1, 2, 3, 4, 5, 6, 7, 8])
                ->update([
                    'is_available' => false,
                    'is_popular' => false,
                ]);
        }

        // Nonaktifkan paket katering lama (ID 1-3) secara aman tanpa menghapus record
        if (Schema::hasTable('catering_packages')) {
            DB::table('catering_packages')
                ->whereIn('id', [1, 2, 3])
                ->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $cols = array_values(array_filter(
                    ['serving_type', 'lauk_count', 'include_drink'],
                    fn (string $col) => Schema::hasColumn('orders', $col)
                ));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
