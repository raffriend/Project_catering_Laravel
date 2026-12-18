<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CateringPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CateringPackageController extends Controller
{
    public function index()
    {
        $packages = CateringPackage::with('category')->latest('id')->paginate(10);
        return view('admin.packages.index', compact('packages'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $prasmananCategoryId = Category::where('slug', 'katering-prasmanan')->value('id');

        return view('admin.packages.create', compact('categories', 'prasmananCategoryId'));
    }

    public function store(Request $request)
    {
        $packageType = $request->input('package_type', 'prasmanan');
        $minOrderRule = $packageType === 'prasmanan' ? 'required|integer|min:100' : 'required|integer|min:1';

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'package_type' => 'nullable|in:prasmanan,paket',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_package' => 'required|numeric|min:0',
            'min_order' => $minOrderRule,
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'includes' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'min_order.min' => $packageType === 'prasmanan'
                ? 'Minimal pemesanan untuk Katering Prasmanan adalah 100 porsi.'
                : 'Minimal pemesanan minimal 1 porsi.',
        ]);

        $slug = Str::slug($validated['name']) . '-' . rand(100, 999);
        $imagePath = $this->handlePackageImage($request, $validated['name'], $slug);

        $defaultCategoryId = Category::where('slug', 'katering-prasmanan')->value('id');

        CateringPackage::create([
            'category_id' => $validated['category_id'] ?? $defaultCategoryId,
            'package_type' => $packageType,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'price_per_package' => $validated['price_per_package'],
            'min_order' => $validated['min_order'],
            'image' => $imagePath,
            'includes' => $validated['includes'] ?? null,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.packages.index')->with('success', 'Paket katering baru berhasil ditambahkan.');
    }

    public function edit(CateringPackage $package)
    {
        $categories = Category::where('is_active', true)
            ->orWhere('id', $package->category_id)
            ->orderBy('name')
            ->get();

        return view('admin.packages.edit', compact('package', 'categories'));
    }

    public function update(Request $request, CateringPackage $package)
    {
        $packageType = $request->input('package_type', $package->package_type ?? 'prasmanan');
        $minOrderRule = $packageType === 'prasmanan' ? 'required|integer|min:100' : 'required|integer|min:1';

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'package_type' => 'nullable|in:prasmanan,paket',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_per_package' => 'required|numeric|min:0',
            'min_order' => $minOrderRule,
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'includes' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'min_order.min' => $packageType === 'prasmanan'
                ? 'Minimal pemesanan untuk Katering Prasmanan adalah 100 porsi.'
                : 'Minimal pemesanan minimal 1 porsi.',
        ]);

        $imagePath = $package->image;
        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/packages');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $imageName = time() . '_' . Str::slug($validated['name']) . '.' . $request->file('image')->getClientOriginalExtension();
            $request->file('image')->move($uploadDir, $imageName);
            $imagePath = 'uploads/packages/' . $imageName;
        }

        $package->update([
            'category_id' => $validated['category_id'] ?? $package->category_id,
            'package_type' => $packageType,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . $package->id,
            'description' => $validated['description'] ?? null,
            'price_per_package' => $validated['price_per_package'],
            'min_order' => $validated['min_order'],
            'image' => $imagePath,
            'includes' => $validated['includes'] ?? null,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin.packages.index')->with('success', 'Paket katering berhasil diperbarui.');
    }

    public function destroy(CateringPackage $package)
    {
        $package->delete();
        return redirect()->route('admin.packages.index')->with('success', 'Paket katering berhasil dihapus.');
    }

    protected function handlePackageImage(Request $request, string $packageName, string $slug): string
    {
        if ($request->hasFile('image')) {
            $uploadDir = public_path('uploads/packages');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $imageName = time() . '_' . Str::slug($packageName) . '.' . $request->file('image')->getClientOriginalExtension();
            $request->file('image')->move($uploadDir, $imageName);
            return 'uploads/packages/' . $imageName;
        }

        $placeholderDir = public_path('img/placeholders/packages');
        if (!is_dir($placeholderDir)) {
            mkdir($placeholderDir, 0755, true);
        }

        $placeholderFile = "img/placeholders/packages/{$slug}.svg";
        $safeTitle = htmlspecialchars($packageName, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"600\" height=\"400\" viewBox=\"0 0 600 400\"><rect width=\"600\" height=\"400\" rx=\"16\" fill=\"#0F172B\"/><text x=\"300\" y=\"190\" text-anchor=\"middle\" fill=\"#FFFFFF\" font-family=\"Arial, sans-serif\" font-size=\"26\" font-weight=\"700\">{$safeTitle}</text><text x=\"300\" y=\"230\" text-anchor=\"middle\" fill=\"#FEA116\" font-family=\"Arial, sans-serif\" font-size=\"14\">Placeholder Paket Prasmanan</text></svg>";
        file_put_contents(public_path($placeholderFile), $svg);

        return $placeholderFile;
    }
}
