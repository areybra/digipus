<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Librarian\CategoryRequest;
use App\Models\Category;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class CategoryController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $categories = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get();

        return view('librarian.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create()
    {
        return redirect()->route('librarian.categories.index');
    }

    public function store(CategoryRequest $request)
    {
        $category = Category::create($request->validated());

        return redirect()
            ->route('librarian.categories.index')
            ->with('status', 'Kategori "'.$category->name.'" ditambahkan.');
    }

    public function edit(Category $category)
    {
        return redirect()->route('librarian.categories.index');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();

        if (blank($data['slug'] ?? null)) {
            unset($data['slug']);
        }

        $category->update($data);

        return redirect()
            ->route('librarian.categories.index')
            ->with('status', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->books()->exists()) {
            return redirect()
                ->route('librarian.categories.index')
                ->with('error', 'Kategori "'.$category->name.'" masih dipakai buku lain. Pindahkan buku tersebut sebelum menghapus kategori.');
        }

        $category->delete();

        return redirect()
            ->route('librarian.categories.index')
            ->with('status', 'Kategori "'.$category->name.'" dihapus.');
    }
}
