<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Brand::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Brands', ['brands' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $request->validate(['code' => 'required|string|max:50|unique:brands,code', 'name' => 'required|string|max:255']);
        Brand::create($request->only('code','name') + ['is_active' => $request->boolean('is_active', true)]);
        return $this->backWith('Brand dibuat.');
    }
    public function update(Request $request, Brand $brand)
    {
        $this->authorize('master.update');
        $request->validate(['code' => ['required','string','max:50', Rule::unique('brands')->ignore($brand->id)], 'name' => 'required|string|max:255']);
        $brand->update($request->only('code','name') + ['is_active' => $request->boolean('is_active')]);
        return $this->backWith('Brand diperbarui.');
    }
    public function destroy(Brand $brand)
    {
        $this->authorize('master.delete');
        $brand->update(['is_active' => false]);
        $brand->delete();
        return $this->backWith('Brand dinonaktifkan.');
    }
}
