<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bank_accounts')) {
            Schema::create('bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('bank_name', 80);
                $table->string('account_number', 60);
                $table->string('account_holder', 120);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            DB::table('bank_accounts')->insert([
                [
                    'bank_name' => 'Bank BCA',
                    'account_number' => '123-456-7890',
                    'account_holder' => 'CV. Kedai Agung',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'bank_name' => 'Bank Mandiri',
                    'account_number' => '140-00-1234567-8',
                    'account_holder' => 'CV. Kedai Agung',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'bank_name' => 'Bank BRI',
                    'account_number' => '0123-01-001234-53-0',
                    'account_holder' => 'CV. Kedai Agung',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (!Schema::hasTable('payment_method_settings')) {
            Schema::create('payment_method_settings', function (Blueprint $table) {
                $table->id();
                $table->string('method_key', 40)->unique();
                $table->string('label', 80);
                $table->boolean('is_active')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            DB::table('payment_method_settings')->insert([
                'method_key' => 'cash',
                'label' => 'Cash / COD (Bayar di Tempat)',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_method_settings');
        Schema::dropIfExists('bank_accounts');
    }
};
