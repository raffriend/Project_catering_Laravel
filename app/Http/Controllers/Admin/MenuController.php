<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $query = Menu::with('category');

        if ($request->filled('category_id')) {
            $selectedCat = Category::find($request->category_id);
            if ($selectedCat && $selectedCat->slug === 'katering-nasi-kotak') {
                $query->where(function ($q) use ($selectedCat) {
                    $q->where('category_id', $selectedCat->id)
                        ->orWhere('is_nasi_kotak', true);
                });
            } else {
                $query->where('category_id', $request->category_id);
            }
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('is_popular')) {
            $query->where('is_popular', true);
        }

        if ($request->filled('is_daily')) {
            $query->where('is_daily', true);
        }

        if ($request->filled('is_nasi_kotak')) {
            $query->where('is_nasi_kotak', true);
        }

        $menus = $query->latest('id')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.menus.index', compact('menus', 'categories'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('admin.menus.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'variants_text' => 'nullable|string|max:2000',
            'variants' => 'nullable|array',
            'variants.*' => 'nullable|string|max:120',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_daily' => 'boolean',
            'is_popular' => 'boolean',
            'is_available' => 'boolean',
            'is_nasi_kotak' => 'boolean',
        ], [
            'category_id.required' => 'Pilih kategori menu.',
            'name.required' => 'Nama menu wajib diisi.',
            'price.required' => 'Harga menu wajib diisi.',
            'price.numeric' => 'Harga harus berupa angka.',
            'image.image' => 'File harus berupa gambar.',
        ]);

        $slug = Str::slug($validated['name']) . '-' . rand(100, 999);
        $imagePath = $this->handleImageUpload($request, $validated['name'], $slug);

        $category = Category::find($validated['category_id']);
        $isNasiKotak = $request->has('is_nasi_kotak')
            || ($category && $category->slug === 'katering-nasi-kotak');

        Menu::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'variants' => $this->parseVariants($request),
            'price' => $validated['price'],
            'image' => $imagePath,
            'is_daily' => $request->has('is_daily'),
            'is_popular' => $request->has('is_popular'),
            'is_available' => $request->has('is_available'),
            'is_nasi_kotak' => $isNasiKotak,
        ]);

        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil ditambahkan ke katalog.');
    }

    public function edit(Menu $menu)
    {
        $categories = Category::where('is_active', true)
            ->orWhere('id', $menu->category_id)
            ->orderBy('name')
            ->get();

        return view('admin.menus.edit', compact('menu', 'categories'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'variants_text' => 'nullable|string|max:2000',
            'variants' => 'nullable|array',
            'variants.*' => 'nullable|string|max:120',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'is_daily' => 'boolean',
            'is_popular' => 'boolean',
            'is_available' => 'boolean',
            'is_nasi_kotak' => 'boolean',
        ]);

        $imagePath = $menu->image;
        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/menus');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $imageName = time() . '_' . Str::slug($validated['name']) . '.' . $request->file('image')->getClientOriginalExtension();
            $request->file('image')->move($uploadDir, $imageName);
            $imagePath = 'uploads/menus/' . $imageName;
        }

        $category = Category::find($validated['category_id']);
        $isNasiKotak = $request->has('is_nasi_kotak')
            || ($category && $category->slug === 'katering-nasi-kotak');

        $menu->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . $menu->id,
            'description' => $validated['description'] ?? null,
            'variants' => $this->parseVariants($request),
            'price' => $validated['price'],
            'image' => $imagePath,
            'is_daily' => $request->has('is_daily'),
            'is_popular' => $request->has('is_popular'),
            'is_available' => $request->has('is_available'),
            'is_nasi_kotak' => $isNasiKotak,
        ]);

        return redirect()->route('admin.menus.index')->with('success', 'Menu ' . $menu->name . ' berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();
        return redirect()->route('admin.menus.index')->with('success', 'Menu berhasil dihapus dari sistem.');
    }

    /**
     * @return array<int, string>|null
     */
    protected function parseVariants(Request $request): ?array
    {
        $items = [];

        if (is_array($request->input('variants'))) {
            $items = $request->input('variants');
        } elseif ($request->filled('variants_text')) {
            $raw = str_replace("\r\n", "\n", (string) $request->input('variants_text'));
            $items = preg_split('/[\n,]+/', $raw) ?: [];
        }

        $normalized = array_values(array_unique(array_filter(array_map(
            fn ($v) => trim((string) $v),
            $items
        ), fn ($v) => $v !== '')));

        return empty($normalized) ? null : $normalized;
    }

    protected function handleImageUpload(Request $request, string $menuName, string $slug): string
    {
        $uploadDir = public_path('uploads/menus');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if ($request->hasFile('image')) {
            $imageName = time() . '_' . Str::slug($menuName) . '.' . $request->file('image')->getClientOriginalExtension();
            $request->file('image')->move($uploadDir, $imageName);
            return 'uploads/menus/' . $imageName;
        }

        // Generate a distinct SVG placeholder per newly created menu when no real photo is uploaded yet
        $placeholderDir = public_path('img/placeholders/menus');
        if (!is_dir($placeholderDir)) {
            mkdir($placeholderDir, 0755, true);
        }

        $placeholderFile = "img/placeholders/menus/{$slug}.svg";
        $safeTitle = htmlspecialchars($menuName, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"600\" height=\"400\" viewBox=\"0 0 600 400\"><rect width=\"600\" height=\"400\" rx=\"16\" fill=\"#0F172B\"/><text x=\"300\" y=\"190\" text-anchor=\"middle\" fill=\"#FFFFFF\" font-family=\"Arial, sans-serif\" font-size=\"26\" font-weight=\"700\">{$safeTitle}</text><text x=\"300\" y=\"230\" text-anchor=\"middle\" fill=\"#FEA116\" font-family=\"Arial, sans-serif\" font-size=\"14\">Placeholder — Unggah Foto Asli Menu</text></svg>";
        file_put_contents(public_path($placeholderFile), $svg);

        return $placeholderFile;
    }
}
