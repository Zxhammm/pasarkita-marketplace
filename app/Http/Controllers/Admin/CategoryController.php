<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FR-ADM-02: Master kategori global. */
class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->orderBy('name')->get();

        return view('admin.categories', compact('categories'));
    }

    public static function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($category?->id)],
            'slug' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category?->id)],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create(self::validated($request));

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update(self::validated($request, $category));

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori masih dipakai oleh produk dan tidak dapat dihapus.');
        }
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
