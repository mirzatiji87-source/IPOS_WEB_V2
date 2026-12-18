<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Salesperson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Customer::with('group')->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")));
        return Inertia::render('Master/Customers', [
            'customers' => $this->paginateProps($q->latest()),
            'groups' => CustomerGroup::where('is_active', true)->orderBy('name')->get(),
            'salespeople' => Salesperson::where('is_active', true)->orderBy('name')->get(),
            'filters' => $request->only('search'),
        ]);
    }
    private function rules(?Customer $customer = null): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('customers', 'code')->ignore($customer?->id)],
            'name' => 'required|string|max:255',
            'customer_group_id' => 'nullable|exists:customer_groups,id',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'npwp' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric|min:0',
            'default_salesperson_id' => 'nullable|exists:salespeople,id',
            'is_active' => 'boolean',
        ];
    }
    public function store(Request $request)
    {
        $this->authorize('master.create');
        $data = $request->validate($this->rules());
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);
        Customer::create($data);
        return $this->backWith('Pelanggan dibuat.');
    }
    public function update(Request $request, Customer $customer)
    {
        $this->authorize('master.update');
        $data = $request->validate($this->rules($customer));
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $customer->update($data);
        return $this->backWith('Pelanggan diperbarui.');
    }
    public function destroy(Customer $customer)
    {
        $this->authorize('master.delete');
        $customer->update(['is_active' => false]);
        $customer->delete();
        return $this->backWith('Pelanggan dinonaktifkan.');
    }

    public function groups()
    {
        $this->authorize('master.view');
        return Inertia::render('Master/CustomerGroups', ['groups' => CustomerGroup::latest()->paginate(20)]);
    }
    public function storeGroup(Request $request)
    {
        $this->authorize('master.create');
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:customer_groups,code',
            'name' => 'required|string|max:255',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'price_level' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);
        CustomerGroup::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'discount_percent' => $data['discount_percent'] ?? 0,
            'price_level' => $data['price_level'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);
        return $this->backWith('Grup dibuat.');
    }
    public function updateGroup(Request $request, CustomerGroup $customerGroup)
    {
        $this->authorize('master.update');
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('customer_groups', 'code')->ignore($customerGroup->id)],
            'name' => 'required|string|max:255',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'price_level' => 'nullable|string|max:50',
            'is_active' => 'boolean',
        ]);
        $customerGroup->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'discount_percent' => $data['discount_percent'] ?? 0,
            'price_level' => $data['price_level'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);
        return $this->backWith('Grup diperbarui.');
    }
    public function destroyGroup(CustomerGroup $customerGroup)
    {
        $this->authorize('master.delete');
        $customerGroup->update(['is_active' => false]);
        return $this->backWith('Grup dinonaktifkan.');
    }
}
