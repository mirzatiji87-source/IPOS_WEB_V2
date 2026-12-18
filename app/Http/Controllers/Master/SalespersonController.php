<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Salesperson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SalespersonController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Salesperson::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Salespeople', ['salespeople' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $request->validate(['code' => 'required|string|max:50|unique:salespeople,code', 'name' => 'required|string|max:255']);
        Salesperson::create($request->only('code','name','phone','email') + ['commission_config' => $request->input('commission_config'), 'is_active' => $request->boolean('is_active', true)]);
        return $this->backWith('Sales dibuat.');
    }
    public function update(Request $request, Salesperson $salesperson)
    {
        $this->authorize('master.update');
        $request->validate(['code' => ['required','string','max:50', Rule::unique('salespeople')->ignore($salesperson->id)], 'name' => 'required|string|max:255']);
        $salesperson->update($request->only('code','name','phone','email') + ['commission_config' => $request->input('commission_config'), 'is_active' => $request->boolean('is_active')]);
        return $this->backWith('Sales diperbarui.');
    }
    public function destroy(Salesperson $salesperson)
    {
        $this->authorize('master.delete');
        $salesperson->update(['is_active' => false]); $salesperson->delete();
        return $this->backWith('Sales dinonaktifkan.');
    }
}
