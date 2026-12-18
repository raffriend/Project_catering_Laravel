<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CateringPackage;
use App\Models\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::where('is_active', true)
            ->with([
                'menus' => fn ($q) => $q->where('is_available', true),
                'packages' => fn ($q) => $q->where('is_active', true),
            ])
            ->get();

        $nasiKotakCount = Menu::where('is_available', true)
            ->where('is_nasi_kotak', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->count();

        $query = Menu::with('category')
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true));

        $selectedCategory = $request->query('category');

        if ($request->filled('category')) {
            if ($selectedCategory === 'katering-nasi-kotak') {
                $query->where(function ($q) {
                    $q->where('is_nasi_kotak', true)
                        ->orWhereHas('category', fn ($c) => $c->where('slug', 'katering-nasi-kotak'));
                });
            } else {
                $query->whereHas('category', function ($q) use ($selectedCategory) {
                    $q->where('slug', $selectedCategory);
                });
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $menus = $query->orderBy('id')->paginate(12)->withQueryString();
        $dailyMenus = Menu::where('is_daily', true)
            ->where('is_available', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->get();

        $prasmananPackages = ($selectedCategory === 'katering-prasmanan' || !$request->filled('category'))
            ? CateringPackage::where('is_active', true)->orderBy('price_per_package')->get()
            : collect();

        return view('public.menu', compact(
            'categories',
            'menus',
            'dailyMenus',
            'nasiKotakCount',
            'prasmananPackages',
            'selectedCategory'
        ));
    }
}
