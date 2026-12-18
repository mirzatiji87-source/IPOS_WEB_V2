<?php
namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DiscountPeriod;
use App\Models\Item;
use App\Models\ItemDiscountTier;
use App\Models\ItemPrice;
use App\Models\Unit;
use App\Models\UnitConversion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('master.view');
        $q = Item::with('brand:id,name', 'category:id,name', 'baseUnit:id,name', 'conversions', 'prices', 'discountTiers', 'discountPeriods')
            ->when($request->search, fn ($qq) => $qq->where(fn ($w) => $w->where('code', 'like', "%{$request->search}%")->orWhere('name', 'like', "%{$request->search}%")->orWhere('barcode', 'like', "%{$request->search}%")))
            ->when($request->type, fn ($qq) => $qq->where('type', $request->type))
            ->when($request->brand_id, fn ($qq) => $qq->where('brand_id', $request->brand_id));
        return Inertia::render('Master/Items', [
            'items' => $this->paginateProps($q->latest()),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::where('is_active', true)->orderBy('name')->get(),
            'filters' => $request->only('search','type','brand_id'),
        ]);
    }

    public function show(Item $item)
    {
        $this->authorize('master.view');
        $item->load(['brand','category','baseUnit','purchaseUnit','saleUnit','conversions.fromUnit','conversions.toUnit','prices.unit','discountTiers','discountPeriods']);
        return Inertia::render('Master/ItemDetail', ['item' => $item]);
    }

    public function store(Request $request)
    {
        $this->authorize('master.create');
        $data = $request->validate($this->rules());
        foreach (['min_stock', 'cost_price', 'sale_price'] as $numKey) {
            $data[$numKey] = $data[$numKey] ?? 0;
        }
        $this->validateRelations($data);
        $item = DB::transaction(function () use ($request, $data) {
            if ($request->hasFile('image')) {
                $data['image_path'] = $request->file('image')->store('items', 'public');
            }
            $item = Item::create($data);
            $this->syncRelations($item, $request);
            return $item;
        });
        return redirect()->route('master.items.show', $item)->with('message', ['type' => 'success', 'text' => 'Item dibuat.']);
    }

    public function update(Request $request, Item $item)
    {
        $this->authorize('master.update');
        $data = $request->validate($this->rules($item->id));
        foreach (['min_stock', 'cost_price', 'sale_price'] as $numKey) {
            $data[$numKey] = $data[$numKey] ?? 0;
        }
        $this->validateRelations($data);
        $oldImage = $item->image_path;
        DB::transaction(function () use ($request, $data, $item) {
            if ($request->hasFile('image')) {
                $data['image_path'] = $request->file('image')->store('items', 'public');
            }
            $item->update($data);
            $this->syncRelations($item, $request);
        });
        if ($oldImage && $oldImage !== $item->image_path) {
            Storage::disk('public')->delete($oldImage);
        }
        return $this->backWith('Item diperbarui.');
    }

    public function destroy(Item $item)
    {
        $this->authorize('master.delete');
        $item->update(['is_active' => false]);
        $item->delete();
        return $this->backWith('Item dinonaktifkan.');
    }

    public function barcode(Item $item)
    {
        $this->authorize('master.view');
        // Simple barcode label data; frontend renders code128 text (no heavy lib) + print PDF.
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('barcodes.item', ['item' => $item]);
        return $pdf->download('barcode-' . $item->code . '.pdf');
    }

    private function rules(?int $ignore = null): array
    {
        return [
            'code' => ['required','string','max:50', Rule::unique('items','code')->ignore($ignore)],
            'barcode' => ['nullable','string','max:100', Rule::unique('items','barcode')->ignore($ignore)],
            'name' => 'required|string|max:255',
            'type' => 'required|in:INV,SRV,NON-INV,ASM',
            'brand_id' => 'nullable|exists:brands,id',
            'category_id' => 'nullable|exists:categories,id',
            'base_unit_id' => 'nullable|exists:units,id',
            'purchase_unit_id' => 'nullable|exists:units,id',
            'sale_unit_id' => 'nullable|exists:units,id',
            'min_stock' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'is_serialized' => 'boolean',
            'earn_points' => 'boolean',
            'datasheet' => 'nullable|string',
            'tax_code' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'conversions' => 'nullable|array',
            'conversions.*.from_unit_id' => 'required_with:conversions|exists:units,id',
            'conversions.*.to_unit_id' => 'required_with:conversions|exists:units,id',
            'conversions.*.factor' => 'required_with:conversions|numeric|gt:0',
            'prices' => 'nullable|array',
            'prices.*.unit_id' => 'nullable|exists:units,id',
            'prices.*.min_qty' => 'nullable|numeric|min:0',
            'prices.*.level' => 'nullable|string|max:50',
            'prices.*.price' => 'required_with:prices|numeric|min:0',
            'discount_tiers' => 'nullable|array',
            'discount_tiers.*.min_qty' => 'required_with:discount_tiers|numeric|min:0',
            'discount_tiers.*.discount_percent' => 'required_with:discount_tiers|numeric|min:0|max:100',
            'discount_tiers.*.sequence' => 'nullable|integer|min:1',
            'discount_periods' => 'nullable|array',
            'discount_periods.*.start_date' => 'required_with:discount_periods|date',
            'discount_periods.*.end_date' => 'required_with:discount_periods|date|after_or_equal:start_date',
            'discount_periods.*.discount_percent' => 'required_with:discount_periods|numeric|min:0|max:100',
        ];
    }

    private function validateRelations(array $data): void
    {
        // conversions must not self-loop
        if (!empty($data['conversions'])) {
            foreach ($data['conversions'] as $c) {
                if ($c['from_unit_id'] == ($c['to_unit_id'] ?? null)) {
                    abort(422, 'Konversi satuan tidak boleh ke satuan yang sama.');
                }
            }
        }
    }

    private function syncRelations(Item $item, Request $request): void
    {
        $manage = $request->boolean('manage_relations');
        if ($manage || $request->has('conversions')) {
            $item->conversions()->delete();
            foreach ($request->input('conversions', []) as $c) {
                UnitConversion::create(['item_id' => $item->id, 'from_unit_id' => $c['from_unit_id'], 'to_unit_id' => $c['to_unit_id'], 'factor' => $c['factor']]);
            }
        }
        if ($manage || $request->has('prices')) {
            $item->prices()->delete();
            foreach ($request->input('prices', []) as $p) {
                ItemPrice::create(['item_id' => $item->id, 'unit_id' => $p['unit_id'] ?? null, 'min_qty' => $p['min_qty'] ?? null, 'level' => $p['level'] ?? null, 'price' => $p['price']]);
            }
        }
        if ($manage || $request->has('discount_tiers')) {
            $item->discountTiers()->delete();
            foreach ($request->input('discount_tiers', []) as $i => $d) {
                ItemDiscountTier::create(['item_id' => $item->id, 'min_qty' => $d['min_qty'], 'discount_percent' => $d['discount_percent'], 'sequence' => $d['sequence'] ?? ($i + 1)]);
            }
        }
        if ($manage || $request->has('discount_periods')) {
            $item->discountPeriods()->delete();
            foreach ($request->input('discount_periods', []) as $d) {
                DiscountPeriod::create(['item_id' => $item->id, 'start_date' => $d['start_date'], 'end_date' => $d['end_date'], 'discount_percent' => $d['discount_percent'], 'is_active' => true]);
            }
        }
    }
}
