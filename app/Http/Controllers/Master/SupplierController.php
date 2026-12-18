<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Supplier::query()->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Suppliers', ['suppliers' => $this->paginateProps($q->latest()), 'filters' => $request->only('search')]);
    }
    private function rules(?Supplier $supplier = null): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('suppliers', 'code')->ignore($supplier?->id)],
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'npwp' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_term_days' => 'nullable|integer|min:0|max:365',
            'opening_balance' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ];
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $data = $request->validate($this->rules());
        $data['payment_term_days'] = $data['payment_term_days'] ?? 0;
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);
        Supplier::create($data);
        return $this->backWith('Supplier dibuat.');
    }
    public function update(Request $request, Supplier $supplier)
    {
        $this->authorize('master.update');
        $data = $request->validate($this->rules($supplier));
        $data['payment_term_days'] = $data['payment_term_days'] ?? 0;
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $supplier->update($data);
        return $this->backWith('Supplier diperbarui.');
    }
    public function destroy(Supplier $supplier)
    {
        $this->authorize('master.delete');
        $supplier->update(['is_active' => false]);
        $supplier->delete();
        return $this->backWith('Supplier dinonaktifkan.');
    }
}
