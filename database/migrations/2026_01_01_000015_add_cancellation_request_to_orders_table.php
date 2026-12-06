<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'cancellation_status')) {
                $table->string('cancellation_status')->nullable()->after('metode_penyerahan');
            }
            if (!Schema::hasColumn('orders', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancellation_status');
            }
            if (!Schema::hasColumn('orders', 'cancellation_requested_at')) {
                $table->timestamp('cancellation_requested_at')->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('orders', 'cancellation_reviewed_by')) {
                $table->foreignId('cancellation_reviewed_by')
                    ->nullable()
                    ->after('cancellation_requested_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'cancellation_reviewed_at')) {
                $table->timestamp('cancellation_reviewed_at')->nullable()->after('cancellation_reviewed_by');
            }
            if (!Schema::hasColumn('orders', 'cancellation_review_note')) {
                $table->text('cancellation_review_note')->nullable()->after('cancellation_reviewed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'cancellation_reviewed_by')) {
                $table->dropConstrainedForeignId('cancellation_reviewed_by');
            }
            $columnsToDrop = array_values(array_filter([
                'cancellation_status',
                'cancellation_reason',
                'cancellation_requested_at',
                'cancellation_reviewed_at',
                'cancellation_review_note',
            ], fn (string $col) => Schema::hasColumn('orders', $col)));

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
