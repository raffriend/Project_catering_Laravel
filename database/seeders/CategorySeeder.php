<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Katering Prasmanan',
                'slug' => 'katering-prasmanan',
                'description' => 'Layanan katering prasmanan untuk acara besar, instansi, dan hajatan (minimal 100 porsi).',
                'image' => 'img/placeholders/packages/prasmanan-dasar.svg',
                'is_active' => true,
            ],
            [
                'name' => 'Katering Nasi Kotak',
                'slug' => 'katering-nasi-kotak',
                'description' => 'Produk katering nasi kotak praktis tanpa batas minimal 100 porsi dengan beragam pilihan lauk.',
                'image' => 'img/placeholders/menus/nasi-ayam.svg',
                'is_active' => true,
            ],
            [
                'name' => 'Menu Ayam',
                'slug' => 'menu-ayam',
                'description' => 'Aneka menu olahan ayam khas CV. Kedai Agung seperti Ayam Bakar, Rendang, Pop, dan Cincang Ayam.',
                'image' => 'img/placeholders/menus/nasi-ayam-pop.svg',
                'is_active' => true,
            ],
            [
                'name' => 'Menu Ikan',
                'slug' => 'menu-ikan',
                'description' => 'Aneka menu olahan ikan segar: Nila, Patin, Tongkol, Ikan Laut, Lele Goreng Cabe, dan Sarden.',
                'image' => 'img/placeholders/menus/nasi-ikan-nila.svg',
                'is_active' => true,
            ],
            [
                'name' => 'Menu Daging',
                'slug' => 'menu-daging',
                'description' => 'Aneka olahan daging sapi pilihan khas CV. Kedai Agung seperti Dendeng dan Rendang Daging.',
                'image' => 'img/placeholders/menus/nasi-daging.svg',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['slug' => $cat['slug'] ?? Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'image' => $cat['image'],
                    'is_active' => $cat['is_active'],
                ]
            );
        }
    }
}
