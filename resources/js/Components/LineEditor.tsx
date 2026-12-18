import { Btn, Card, Empty, Input, Select, cn } from './ui';
import { PackagePlus, Plus, Trash2 } from 'lucide-react';
import { fmtIDR, fmtNum } from '../lib/utils';

export type Line = {
  item_id: string;
  unit_id: string;
  warehouse_id: string;
  qty_unit: string;
  unit_price: string;
  discount_percent: string;
  serial_numbers: string;
  [key: string]: any;
};

const newLine = (): Line => ({
  item_id: '',
  unit_id: '',
  warehouse_id: '',
  qty_unit: '1',
  unit_price: '0',
  discount_percent: '0',
  serial_numbers: '',
});

const n = (v: any) => {
  const x = parseFloat(String(v ?? ''));
  return Number.isFinite(x) ? x : 0;
};

export function LinesEditor({
  items,
  lines,
  setLines,
  units = [],
  warehouses = [],
  priceLabel = 'Harga Satuan',
  showPrice = true,
  serialLabel = 'Serial (pisah koma)',
  className = '',
}: any) {
  const list: Line[] = lines || [];
  const hasUnit = (units || []).length > 0;
  const hasWarehouse = (warehouses || []).length > 0;
  const add = () => setLines([...list, newLine()]);
  const upd = (i: number, k: string, v: string) => {
    const a = list.map((row, idx) => (idx === i ? { ...row, [k]: v } : row));
    setLines(a);
  };
  const remove = (i: number) => setLines(list.filter((_: any, x: number) => x !== i));

  const subtotal = list.reduce((sum, l) => {
    const gross = n(l.qty_unit) * n(l.unit_price);
    return sum + gross - (gross * n(l.discount_percent)) / 100;
  }, 0);

  return (
    <div className={cn('space-y-3', className)}>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex items-center gap-2">
          <h3 className="text-sm font-semibold text-slate-800">Baris Item</h3>
          {list.length > 0 && (
            <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/15">
              {list.length} baris
            </span>
          )}
        </div>
        <Btn onClick={add} variant="secondary" size="sm" icon={<Plus className="h-3.5 w-3.5" />}>
          Tambah Baris
        </Btn>
      </div>

      {list.length === 0 ? (
        <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50/60">
          <Empty
            icon={<PackagePlus className="h-5 w-5" />}
            title="Belum ada baris item"
            description="Tambahkan minimal satu item untuk melanjutkan transaksi."
            action={<Btn onClick={add} variant="outline" size="sm" icon={<Plus className="h-3.5 w-3.5" />}>Tambah Baris Pertama</Btn>}
            className="py-7"
          />
        </div>
      ) : (
        <div className="space-y-2.5">
          {list.map((l, i) => {
            const lineTotal = n(l.qty_unit) * n(l.unit_price) * (1 - n(l.discount_percent) / 100);
            return (
              <div key={i} className="rounded-xl border border-slate-200 bg-slate-50/40 p-3 sm:p-4">
                <div className="mb-3 flex items-center justify-between gap-2">
                  <div className="flex min-w-0 items-center gap-2">
                    <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-slate-200/80 text-[11px] font-semibold text-slate-600">
                      {i + 1}
                    </span>
                    <span className="truncate text-xs text-slate-500">Item transaksi</span>
                  </div>
                  <button
                    type="button"
                    onClick={() => remove(i)}
                    className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:border-red-200 hover:bg-red-50"
                    title="Hapus baris"
                    aria-label={`Hapus baris ${i + 1}`}
                  >
                    <Trash2 className="h-3.5 w-3.5" />
                  </button>
                </div>

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
                  <div className="sm:col-span-2 lg:col-span-5">
                    <Select
                      label="Item"
                      value={l.item_id}
                      onChange={(e: any) => upd(i, 'item_id', e.target.value)}
                    >
                      <option value="">— Pilih item —</option>
                      {(items || []).map((it: any) => (
                        <option key={it.id} value={it.id}>
                          {it.code} — {it.name}{it.type ? ` (${it.type})` : ''}
                        </option>
                      ))}
                    </Select>
                  </div>
                  <div className="lg:col-span-2">
                    <Input
                      label="Qty"
                      type="number"
                      inputMode="decimal"
                      min="0"
                      step="0.0001"
                      value={l.qty_unit}
                      onChange={(e: any) => upd(i, 'qty_unit', e.target.value)}
                    />
                  </div>
                  {showPrice && (
                    <div className="lg:col-span-3">
                      <Input
                        label={priceLabel}
                        type="number"
                        inputMode="decimal"
                        min="0"
                        step="0.01"
                        value={l.unit_price}
                        onChange={(e: any) => upd(i, 'unit_price', e.target.value)}
                      />
                    </div>
                  )}
                  <div className={showPrice ? 'lg:col-span-2' : 'lg:col-span-5'}>
                    <Input
                      label="Diskon %"
                      type="number"
                      inputMode="decimal"
                      min="0"
                      max="100"
                      step="0.01"
                      value={l.discount_percent}
                      onChange={(e: any) => upd(i, 'discount_percent', e.target.value)}
                    />
                  </div>
                  {(hasUnit || hasWarehouse) && (
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:col-span-2 lg:col-span-12">
                      {hasUnit && (
                        <Select label="Satuan" value={l.unit_id} onChange={(e: any) => upd(i, 'unit_id', e.target.value)}>
                          <option value="">— Satuan dasar —</option>
                          {(units || []).map((u: any) => <option key={u.id} value={u.id}>{u.name}</option>)}
                        </Select>
                      )}
                      {hasWarehouse && (
                        <Select label="Gudang Baris" value={l.warehouse_id} onChange={(e: any) => upd(i, 'warehouse_id', e.target.value)}>
                          <option value="">— Gudang default —</option>
                          {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}</option>)}
                        </Select>
                      )}
                    </div>
                  )}
                  <div className="sm:col-span-2 lg:col-span-12">
                    <Input
                      label={serialLabel}
                      value={l.serial_numbers}
                      onChange={(e: any) => upd(i, 'serial_numbers', e.target.value)}
                      placeholder="Contoh: SN001, SN002"
                    />
                  </div>
                </div>

                <div className="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-2.5 text-xs">
                  <span className="text-slate-500">
                    Qty <b className="font-medium text-slate-700">{fmtNum(l.qty_unit)}</b>
                    {showPrice && <> × Rp {fmtIDR(l.unit_price)}</>}
                    {n(l.discount_percent) > 0 && <> · diskon {fmtNum(l.discount_percent)}%</>}
                  </span>
                  {showPrice && (
                    <span className="font-semibold text-slate-800">Subtotal baris: Rp {fmtIDR(lineTotal)}</span>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      )}

      {list.length > 0 && showPrice && (
        <Card className="flex flex-wrap items-center justify-between gap-2 bg-slate-50 px-4 py-3 shadow-none">
          <span className="text-xs text-slate-500">Subtotal baris (sebelum pajak/biaya lain yang dihitung sistem)</span>
          <span className="text-sm font-bold tabular-nums text-slate-900">Rp {fmtIDR(subtotal)}</span>
        </Card>
      )}
    </div>
  );
}
