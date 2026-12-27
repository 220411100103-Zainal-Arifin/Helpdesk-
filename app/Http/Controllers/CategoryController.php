<?php
namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', ['categories' => Category::withCount('tickets')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Category::create($request->validate(['name' => 'required|string|max:50|unique:categories']));

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function destroy(Category $category)
    {
        if ($category->tickets()->exists()) {
            return back()->withErrors(['name' => 'Kategori masih dipakai tiket.']);
        }

        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }
}
