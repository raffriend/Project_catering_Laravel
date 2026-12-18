<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('qris_settings')) {
            Schema::create('qris_settings', function (Blueprint $table) {
                $table->id();
                $table->string('title')->default('QRIS CV. Kedai Agung');
                $table->string('image_path');
                $table->boolean('is_active')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('is_active');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'qris_setting_id')) {
                    $table->foreignId('qris_setting_id')->nullable()->after('payment_method')->constrained('qris_settings')->nullOnDelete();
                }
                if (!Schema::hasColumn('payments', 'qris_image_snapshot')) {
                    $table->string('qris_image_snapshot')->nullable()->after('qris_setting_id');
                }
                if (!Schema::hasColumn('payments', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('notes');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (Schema::hasColumn('payments', 'qris_setting_id')) {
                    $table->dropConstrainedForeignId('qris_setting_id');
                }
                $cols = array_values(array_filter(['qris_image_snapshot', 'rejection_reason'], fn ($c) => Schema::hasColumn('payments', $c)));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('qris_settings');
    }
};
