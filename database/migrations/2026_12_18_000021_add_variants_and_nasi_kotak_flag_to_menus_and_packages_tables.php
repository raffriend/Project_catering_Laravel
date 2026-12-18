<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menus')) {
            Schema::table('menus', function (Blueprint $table) {
                if (!Schema::hasColumn('menus', 'variants')) {
                    $table->json('variants')->nullable()->after('description');
                }
                if (!Schema::hasColumn('menus', 'is_nasi_kotak')) {
                    $table->boolean('is_nasi_kotak')->default(false)->after('is_available');
                }
            });
        }

        if (Schema::hasTable('catering_packages')) {
            Schema::table('catering_packages', function (Blueprint $table) {
                if (!Schema::hasColumn('catering_packages', 'category_id')) {
                    $table->foreignId('category_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
                }
                if (!Schema::hasColumn('catering_packages', 'package_type')) {
                    $table->string('package_type', 50)->nullable()->after('name');
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'variant')) {
                    $table->string('variant')->nullable()->after('item_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'variant')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->dropColumn('variant');
            });
        }

        if (Schema::hasTable('catering_packages')) {
            Schema::table('catering_packages', function (Blueprint $table) {
                if (Schema::hasColumn('catering_packages', 'category_id')) {
                    $table->dropConstrainedForeignId('category_id');
                }
                if (Schema::hasColumn('catering_packages', 'package_type')) {
                    $table->dropColumn('package_type');
                }
            });
        }

        if (Schema::hasTable('menus')) {
            Schema::table('menus', function (Blueprint $table) {
                $cols = array_values(array_filter(['variants', 'is_nasi_kotak'], fn ($c) => Schema::hasColumn('menus', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
