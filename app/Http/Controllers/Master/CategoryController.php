<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Category::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Categories', ['categories' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $request->validate(['code' => 'required|string|max:50|unique:categories,code', 'name' => 'required|string|max:255']);
        Category::create($request->only('code','name') + ['is_active' => $request->boolean('is_active', true)]);
        return $this->backWith('Kategori dibuat.');
    }
    public function update(Request $request, Category $category)
    {
        $this->authorize('master.update');
        $request->validate(['code' => ['required','string','max:50', Rule::unique('categories')->ignore($category->id)], 'name' => 'required|string|max:255']);
        $category->update($request->only('code','name') + ['is_active' => $request->boolean('is_active')]);
        return $this->backWith('Kategori diperbarui.');
    }
    public function destroy(Category $category)
    {
        $this->authorize('master.delete');
        $category->update(['is_active' => false]); $category->delete();
        return $this->backWith('Kategori dinonaktifkan.');
    }
}
