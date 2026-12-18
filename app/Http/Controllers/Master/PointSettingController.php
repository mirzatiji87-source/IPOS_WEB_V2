<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PointSetting;
use App\Models\PointTransaction;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PointSettingController extends Controller
{
    public function index()
    {
        $this->authorize('settings.manage');
        return Inertia::render('Master/PointSettings', ['setting' => PointSetting::current(), 'transactions' => PointTransaction::with('customer:id,name,code')->latest()->limit(50)->get()]);
    }
    public function update(Request $request)
    {
        $this->authorize('settings.manage');
        $data = $request->validate([
            'earn_enabled' => 'boolean',
            'earn_per_amount' => 'nullable|numeric|min:0',
            'earn_amount_basis' => 'nullable|numeric|min:0',
            'redeem_value_per_point' => 'nullable|numeric|min:0',
            'expiry_days' => 'nullable|integer|min:0',
        ]);
        PointSetting::current()->update($data);
        return $this->backWith('Pengaturan point disimpan. (Rasio hanya aktif bila diisi pemilik — tidak ada tebakan.)');
    }
}
