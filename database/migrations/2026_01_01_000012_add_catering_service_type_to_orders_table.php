<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('catering_service_type')->nullable()->after('order_type'); // household, institution, event
            $table->string('institution_name')->nullable()->after('customer_name');
            $table->string('pic_name')->nullable()->after('institution_name');
            $table->string('subscription_period')->nullable()->after('delivery_time');
            $table->string('schedule_info')->nullable()->after('subscription_period');
            $table->string('event_type')->nullable()->after('schedule_info');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'catering_service_type',
                'institution_name',
                'pic_name',
                'subscription_period',
                'schedule_info',
                'event_type',
            ]);
        });
    }
};
