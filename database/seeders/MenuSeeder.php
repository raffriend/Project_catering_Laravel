<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $nasiKotakCat = Category::where('slug', 'katering-nasi-kotak')->first();
        $ayamCat = Category::where('slug', 'menu-ayam')->first() ?? $nasiKotakCat;
        $ikanCat = Category::where('slug', 'menu-ikan')->first() ?? $nasiKotakCat;
        $dagingCat = Category::where('slug', 'menu-daging')->first() ?? $nasiKotakCat;

        $menus = [
            [
                'category_id' => $ayamCat->id,
                'name' => 'Nasi Ayam',
                'slug' => 'nasi-ayam',
                'description' => 'Nasi kotak dengan pilihan olahan ayam autentik khas CV. Kedai Agung.',
                'variants' => [
                    'Ayam bakar',
                    'Ayam rendang',
                    'Ayam cabe ijo',
                    'Ayam bumbu',
                    'Ayam gulai',
                    'Ayam cabe merah',
                    'Ayam kecap',
                ],
                'price' => 14000,
                'image' => 'img/placeholders/menus/nasi-ayam.svg',
                'is_daily' => true,
                'is_popular' => true,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ayamCat->id,
                'name' => 'Nasi Ayam Pop',
                'slug' => 'nasi-ayam-pop',
                'description' => 'Nasi kotak dengan lauk Ayam Pop lembut khas rumah makan CV. Kedai Agung.',
                'variants' => null,
                'price' => 16000,
                'image' => 'img/placeholders/menus/nasi-ayam-pop.svg',
                'is_daily' => true,
                'is_popular' => true,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ikanCat->id,
                'name' => 'Nasi Ikan Nila',
                'slug' => 'nasi-ikan-nila',
                'description' => 'Nasi kotak ikan nila segar dengan pilihan bumbu bakar atau cabe merah.',
                'variants' => [
                    'Ikan nila bakar',
                    'Ikan nila cabe merah',
                ],
                'price' => 17000,
                'image' => 'img/placeholders/menus/nasi-ikan-nila.svg',
                'is_daily' => true,
                'is_popular' => true,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ikanCat->id,
                'name' => 'Nasi Patin',
                'slug' => 'nasi-patin',
                'description' => 'Nasi kotak ikan patin pilihan dengan variasi olahan bakar, asam pedas, atau cabe merah.',
                'variants' => [
                    'Patin bakar',
                    'Patin asam pedas',
                    'Patin cabe merah',
                ],
                'price' => 15000,
                'image' => 'img/placeholders/menus/nasi-patin.svg',
                'is_daily' => true,
                'is_popular' => false,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ikanCat->id,
                'name' => 'Nasi Ikan Tongkol',
                'slug' => 'nasi-ikan-tongkol',
                'description' => 'Nasi kotak ikan tongkol gurih dengan pilihan tongkol cabe merah atau gulai kuning rawit.',
                'variants' => [
                    'Tongkol cabe merah',
                    'Tongkol gulai kuning rawit',
                ],
                'price' => 15000,
                'image' => 'img/placeholders/menus/nasi-ikan-tongkol.svg',
                'is_daily' => true,
                'is_popular' => false,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ikanCat->id,
                'name' => 'Nasi Ikan Laut',
                'slug' => 'nasi-ikan-laut',
                'description' => 'Nasi kotak ikan laut segar dengan pilihan goreng cabe merah, bakar, atau gulai kuning rawit.',
                'variants' => [
                    'Ikan laut goreng cabe merah',
                    'Ikan laut bakar',
                    'Ikan laut gulai kuning rawit',
                ],
                'price' => 15000,
                'image' => 'img/placeholders/menus/nasi-ikan-laut.svg',
                'is_daily' => true,
                'is_popular' => false,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ikanCat->id,
                'name' => 'Nasi Lele Goreng Cabe',
                'slug' => 'nasi-lele-goreng-cabe',
                'description' => 'Nasi kotak lele goreng renyah dengan sambal cabe khas Kedai Agung.',
                'variants' => [
                    'Lele goreng cabe',
                ],
                'price' => 15000,
                'image' => 'img/placeholders/menus/nasi-lele-goreng-cabe.svg',
                'is_daily' => true,
                'is_popular' => false,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ayamCat->id,
                'name' => 'Nasi Cincang Ayam',
                'slug' => 'nasi-cincang-ayam',
                'description' => 'Nasi kotak cincang ayam berkuah rempah gurih khas CV. Kedai Agung.',
                'variants' => null,
                'price' => 16000,
                'image' => 'img/placeholders/menus/nasi-cincang-ayam.svg',
                'is_daily' => true,
                'is_popular' => true,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $ikanCat->id,
                'name' => 'Nasi Sarden',
                'slug' => 'nasi-sarden',
                'description' => 'Nasi kotak lauk ikan sarden bumbu balado gurih nikmat.',
                'variants' => null,
                'price' => 16000,
                'image' => 'img/placeholders/menus/nasi-sarden.svg',
                'is_daily' => false,
                'is_popular' => false,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
            [
                'category_id' => $dagingCat->id,
                'name' => 'Nasi Daging',
                'slug' => 'nasi-daging',
                'description' => 'Nasi kotak olahan daging sapi pilihan dengan variasi dendeng atau rendang daging.',
                'variants' => [
                    'Dendeng',
                    'Rendang daging',
                ],
                'price' => 17000,
                'image' => 'img/placeholders/menus/nasi-daging.svg',
                'is_daily' => true,
                'is_popular' => true,
                'is_available' => true,
                'is_nasi_kotak' => true,
            ],
        ];

        foreach ($menus as $m) {
            $slug = $m['slug'] ?? Str::slug($m['name']);
            $existing = Menu::where('slug', $slug)->first();

            // Preserve Owner-uploaded authentic image if already changed from placeholder
            $image = ($existing && $existing->image && str_starts_with($existing->image, 'uploads/'))
                ? $existing->image
                : $m['image'];

            Menu::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $m['category_id'],
                    'name' => $m['name'],
                    'description' => $m['description'],
                    'variants' => $m['variants'],
                    'price' => $m['price'],
                    'image' => $image,
                    'is_daily' => $m['is_daily'],
                    'is_popular' => $m['is_popular'],
                    'is_available' => $m['is_available'],
                    'is_nasi_kotak' => $m['is_nasi_kotak'],
                ]
            );
        }
    }
}
