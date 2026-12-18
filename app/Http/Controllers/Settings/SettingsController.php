<?php
namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\Tax;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SettingsController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $this->authorize('settings.manage');
        $canManageUsers = $request->user()->can('settings.users');
        return Inertia::render('Settings/Index', [
            'company' => CompanySetting::current(),
            'users' => $canManageUsers ? User::with('roles')->latest()->get() : [],
            'roles' => $canManageUsers ? Role::with('permissions')->get() : [],
            'permissions' => Permission::orderBy('name')->pluck('name'),
            'taxes' => Tax::orderByDesc('effective_from')->get(),
            'canManageUsers' => $canManageUsers,
            'canManageSuperadmin' => $request->user()->can('manage-superadmin'),
            'canBackup' => $request->user()->can('settings.backup'),
        ]);
    }

    public function updateCompany(Request $request)
    {
        $this->authorize('settings.manage');
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email',
            'npwp' => 'nullable|string|max:50',
            'currency' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:50',
            'theme_color' => 'nullable|string|max:20',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'background' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [], ['logo' => 'logo', 'background' => 'background']);
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('company', 'public');
        }
        if ($request->hasFile('background')) {
            $data['background_path'] = $request->file('background')->store('company', 'public');
        }
        unset($data['logo'], $data['background']);
        $setting = CompanySetting::current();
        $setting->update($data);
        $this->audit->log('company.update', $setting, [], $data);
        return $this->backWith('Pengaturan perusahaan disimpan.');
    }

    public function storeTax(Request $request)
    {
        $this->authorize('settings.manage');
        $data = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'rate_percent' => 'required|numeric|min:0|max:100',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'notes' => 'nullable|string',
        ]);
        Tax::create($data + ['is_active' => true]);
        return $this->backWith('Tarif pajak disimpan dengan effective date.');
    }

    public function storeUser(Request $request)
    {
        $this->authorize('settings.users');
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string|exists:roles,name',
        ]);
        $role = $data['role'] ?? null;
        if ($role === 'superadmin') {
            $this->authorize('manage-superadmin');
        }
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'is_active' => true]);
        if ($role) $user->assignRole($role);
        $this->audit->log('user.create', $user, [], ['role' => $role]);
        return $this->backWith('User dibuat.');
    }

    public function updateUserRole(Request $request, User $user)
    {
        $this->authorize('settings.users');
        $data = $request->validate(['role' => 'required|string|exists:roles,name']);
        $newRole = $data['role'];
        $targetIsSuperadmin = $user->isSuperAdmin();
        if ($targetIsSuperadmin || $newRole === 'superadmin') {
            $this->authorize('manage-superadmin');
        }
        if ($targetIsSuperadmin && $newRole !== 'superadmin') {
            $superadminCount = User::whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->count();
            if ($superadminCount <= 1) {
                throw ValidationException::withMessages(['role' => 'Superadmin terakhir tidak dapat diturunkan rolenya.']);
            }
        }
        $oldRoles = $user->getRoleNames()->all();
        $user->syncRoles([$newRole]);
        $this->audit->log('user.role.update', $user, ['roles' => $oldRoles], ['roles' => [$newRole]]);
        return $this->backWith('Role user diperbarui.');
    }
}
