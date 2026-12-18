<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Unit::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Units', ['units' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $request->validate(['code' => 'required|string|max:50|unique:units,code', 'name' => 'required|string|max:255']);
        Unit::create($request->only('code','name') + ['is_active' => $request->boolean('is_active', true)]);
        return $this->backWith('Satuan dibuat.');
    }
    public function update(Request $request, Unit $unit)
    {
        $this->authorize('master.update');
        $request->validate(['code' => ['required','string','max:50', Rule::unique('units')->ignore($unit->id)], 'name' => 'required|string|max:255']);
        $unit->update($request->only('code','name') + ['is_active' => $request->boolean('is_active')]);
        return $this->backWith('Satuan diperbarui.');
    }
    public function destroy(Unit $unit)
    {
        $this->authorize('master.delete');
        $unit->update(['is_active' => false]); $unit->delete();
        return $this->backWith('Satuan dinonaktifkan.');
    }
}
