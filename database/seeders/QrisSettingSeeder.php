<?php

namespace Database\Seeders;

use App\Models\QrisSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class QrisSettingSeeder extends Seeder
{
    public function run(): void
    {
        $imagePath = 'qris/kedai-agung-qris-active.jpg';

        if (!Storage::disk('public')->exists($imagePath)) {
            return;
        }

        if (QrisSetting::exists()) {
            return;
        }

        $manager = User::whereIn('role', ['admin', 'owner'])->orderBy('id')->first();

        QrisSetting::create([
            'title' => 'QRIS Resmi CV. Kedai Agung',
            'image_path' => $imagePath,
            'is_active' => true,
            'updated_by' => $manager?->id,
        ]);
    }
}
