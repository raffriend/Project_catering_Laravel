<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CateringPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CateringPackageSeeder extends Seeder
{
    public function run(): void
    {
        $prasmananCategory = Category::where('slug', 'katering-prasmanan')->first();

        $packages = [
            [
                'name' => 'Prasmanan dasar',
                'slug' => 'prasmanan-dasar',
                'package_type' => 'prasmanan',
                'description' => 'Layanan katering prasmanan dasar per porsi (minimal pemesanan 100 porsi).',
                'price_per_package' => 25000,
                'min_order' => 100,
                'image' => 'img/placeholders/packages/prasmanan-dasar.svg',
                'includes' => "• Layanan Katering Prasmanan Dasar\n• Minimal pemesanan 100 porsi\n• Perhitungan total: jumlah porsi × Rp25.000",
                'is_active' => true,
            ],
            [
                'name' => 'Seporsi 2 lauk',
                'slug' => 'seporsi-2-lauk',
                'package_type' => 'prasmanan',
                'description' => 'Layanan katering prasmanan seporsi dengan 2 pilihan lauk (minimal pemesanan 100 porsi).',
                'price_per_package' => 38000,
                'min_order' => 100,
                'image' => 'img/placeholders/packages/seporsi-2-lauk.svg',
                'includes' => "• Layanan Katering Prasmanan Seporsi 2 Lauk\n• Minimal pemesanan 100 porsi\n• Perhitungan total: jumlah porsi × Rp38.000",
                'is_active' => true,
            ],
            [
                'name' => 'Minum',
                'slug' => 'minum',
                'package_type' => 'prasmanan',
                'description' => 'Pilihan sajian minuman katering prasmanan per porsi (minimal pemesanan 100 porsi).',
                'price_per_package' => 5000,
                'min_order' => 100,
                'image' => 'img/placeholders/packages/minum.svg',
                'includes' => "• Sajian Minum Katering Prasmanan\n• Minimal pemesanan 100 porsi\n• Perhitungan total: jumlah porsi × Rp5.000",
                'is_active' => true,
            ],
            [
                'name' => 'Paket lengkap',
                'slug' => 'paket-lengkap',
                'package_type' => 'prasmanan',
                'description' => 'Paket lengkap katering prasmanan untuk acara dan instansi (minimal pemesanan 100 porsi).',
                'price_per_package' => 30000,
                'min_order' => 100,
                'image' => 'img/placeholders/packages/paket-lengkap.svg',
                'includes' => "• Layanan Katering Prasmanan Paket Lengkap\n• Minimal pemesanan 100 porsi\n• Perhitungan total: jumlah porsi × Rp30.000",
                'is_active' => true,
            ],
            [
                'name' => 'Paket lengkap 2 lauk',
                'slug' => 'paket-lengkap-2-lauk',
                'package_type' => 'prasmanan',
                'description' => 'Paket lengkap katering prasmanan dengan 2 pilihan lauk utama (minimal pemesanan 100 porsi).',
                'price_per_package' => 45000,
                'min_order' => 100,
                'image' => 'img/placeholders/packages/paket-lengkap-2-lauk.svg',
                'includes' => "• Layanan Katering Prasmanan Paket Lengkap 2 Lauk\n• Minimal pemesanan 100 porsi\n• Perhitungan total: jumlah porsi × Rp45.000",
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            $slug = $pkg['slug'] ?? Str::slug($pkg['name']);
            $existing = CateringPackage::where('slug', $slug)->first();

            $image = ($existing && $existing->image && str_starts_with($existing->image, 'uploads/'))
                ? $existing->image
                : $pkg['image'];

            CateringPackage::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $prasmananCategory?->id,
                    'name' => $pkg['name'],
                    'package_type' => $pkg['package_type'],
                    'description' => $pkg['description'],
                    'price_per_package' => $pkg['price_per_package'],
                    'min_order' => $pkg['min_order'],
                    'image' => $image,
                    'includes' => $pkg['includes'],
                    'is_active' => $pkg['is_active'],
                ]
            );
        }
    }
}
