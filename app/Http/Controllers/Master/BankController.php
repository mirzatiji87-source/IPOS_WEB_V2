<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BankController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Bank::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Banks', ['banks' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $request->validate(['code' => 'required|string|max:50|unique:banks,code', 'name' => 'required|string|max:255']);
        Bank::create($request->only('code','name','account_number','account_name','branch') + ['is_active' => $request->boolean('is_active', true)]);
        return $this->backWith('Bank dibuat.');
    }
    public function update(Request $request, Bank $bank)
    {
        $this->authorize('master.update');
        $request->validate(['code' => ['required','string','max:50', Rule::unique('banks')->ignore($bank->id)], 'name' => 'required|string|max:255']);
        $bank->update($request->only('code','name','account_number','account_name','branch') + ['is_active' => $request->boolean('is_active')]);
        return $this->backWith('Bank diperbarui.');
    }
    public function destroy(Bank $bank)
    {
        $this->authorize('master.delete');
        $bank->update(['is_active' => false]); $bank->delete();
        return $this->backWith('Bank dinonaktifkan.');
    }
}
