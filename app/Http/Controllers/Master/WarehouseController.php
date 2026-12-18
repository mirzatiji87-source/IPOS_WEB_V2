<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Warehouse::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Warehouses', ['warehouses' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $request->validate(['code' => 'required|string|max:50|unique:warehouses,code', 'name' => 'required|string|max:255']);
        Warehouse::create($request->only('code','name','address') + ['is_active' => $request->boolean('is_active', true), 'is_default' => $request->boolean('is_default')]);
        return $this->backWith('Gudang dibuat.');
    }
    public function update(Request $request, Warehouse $warehouse)
    {
        $this->authorize('master.update');
        $request->validate(['code' => ['required','string','max:50', Rule::unique('warehouses')->ignore($warehouse->id)], 'name' => 'required|string|max:255']);
        $warehouse->update($request->only('code','name','address') + ['is_active' => $request->boolean('is_active'), 'is_default' => $request->boolean('is_default')]);
        return $this->backWith('Gudang diperbarui.');
    }
    public function destroy(Warehouse $warehouse)
    {
        $this->authorize('master.delete');
        $warehouse->update(['is_active' => false]); $warehouse->delete();
        return $this->backWith('Gudang dinonaktifkan.');
    }
}
