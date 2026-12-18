import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Plus, Printer, Search } from 'lucide-react';
import {
  Badge, Btn, Card, Checkbox, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge,
  Table, TableWrap, Tbody, Td, Th, Thead, Tr, Textarea, btnClass,
} from '../../Components/ui';
import { LinesEditor } from '../../Components/LineEditor';
import { fmtIDR } from '../../lib/utils';

export default function Invoices({ invoices, customers, items, salespeople, warehouses, units, orders, filters }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const [sps, setSps] = useState<string[]>(['', '', '', '']);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), customer_id: '', sales_order_id: '', warehouse_id: '', tax_code: '', channel: 'backoffice', salesperson_ids: [] as string[], points_redeem: '', use_customer_credit: false, items: lines, payments: [] });
  const submit = (e: any) => {
    e.preventDefault();
    form.transform((d) => ({ ...d, salesperson_ids: Object.fromEntries(sps.map((v, idx) => [idx + 1, v]).filter(([, v]) => v)), items: lines, channel: 'backoffice' }));
    form.post('/sales/invoices', { preserveScroll: true, onSuccess: () => { setLines([]); setSps(['', '', '', '']); } });
  };
  const setSlot = (slot: number, value: string) => {
    const a = [...sps];
    a[slot] = value;
    setSps(a);
  };
  const data = invoices?.data ?? [];
  const meta = invoices?.meta;
  const selectedOrder = (orders || []).find((o: any) => String(o.id) === String(form.data.sales_order_id));
  const changeOrder = (value: string) => {
    const o = (orders || []).find((x: any) => String(x.id) === String(value));
    form.setData({ ...form.data, sales_order_id: value, customer_id: o?.customer_id ? String(o.customer_id) : form.data.customer_id, warehouse_id: o?.warehouse_id ? String(o.warehouse_id) : form.data.warehouse_id });
    setLines([]);
  };
  const addOrderLine = (it: any) => {
    const factor = parseFloat(it.conversion_factor || '1') || 1;
    const remaining = (parseFloat(it.qty_base || '0') - parseFloat(it.invoiced_qty_base || '0')) / factor;
    const qty = remaining > 0 ? remaining.toFixed(4).replace(/0+$/, '').replace(/\.$/, '') : '1';
    setLines([...lines, { item_id: String(it.item_id), sales_order_item_id: String(it.id), unit_id: it.unit_id ? String(it.unit_id) : '', warehouse_id: '', qty_unit: qty, unit_price: String(it.unit_price ?? '0'), discount_percent: String(it.discount_percent ?? '0'), serial_numbers: '' }]);
  };
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Penjualan Back Office — iPOS Web V2" />
      <PageHeader
        title="Penjualan Back Office"
        subtitle="Posting invoice penjualan non-POS. Untuk transaksi cepat gunakan menu Kasir POS."
        action={(
          <>
            <Link href="/sales/pos" className={btnClass('outline')}><Printer className="h-4 w-4" /> Kasir POS</Link>
            <Link href="/sales/returns" className={btnClass('outline')}>Retur Penjualan</Link>
          </>
        )}
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Invoice Penjualan</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Pelanggan" value={form.data.customer_id} onChange={(e: any) => form.setData('customer_id', e.target.value)} error={form.errors.customer_id}>
              <option value="">— Pilih pelanggan —</option>
              {(customers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="Dari SO (opsional)" value={form.data.sales_order_id} onChange={(e: any) => changeOrder(e.target.value)} error={form.errors.sales_order_id}>
              <option value="">— Langsung tanpa SO —</option>
              {(orders || []).map((s: any) => <option key={s.id} value={s.id}>{s.document_number}</option>)}
            </Select>
            <Select label="Gudang" value={form.data.warehouse_id} onChange={(e: any) => form.setData('warehouse_id', e.target.value)} error={form.errors.warehouse_id}>
              <option value="">— Pilih gudang —</option>
              {(warehouses || []).map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </Select>
            <Input label="Kode Pajak" value={form.data.tax_code} onChange={(e: any) => form.setData('tax_code', e.target.value)} placeholder="Konfigurasi (snapshot)" error={form.errors.tax_code} />
            <Input label="Tukar Point" type="number" inputMode="decimal" step="0.01" min="0" value={form.data.points_redeem} onChange={(e: any) => form.setData('points_redeem', e.target.value)} placeholder="0" error={form.errors.points_redeem} hint="Kosongkan bila tidak menukar point." />
            <div className="flex items-end pb-2">
              <Checkbox label="Pakai Customer Credit" checked={form.data.use_customer_credit} onChange={(e: any) => form.setData('use_customer_credit', e.target.checked)} />
            </div>
          </div>

          <div className="rounded-xl border border-slate-200 bg-slate-50/40 p-3 sm:p-4">
            <div className="mb-2 text-xs font-medium text-slate-600">Salesperson (maksimal 4 slot)</div>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
              {[0, 1, 2, 3].map((slot) => (
                <Select
                  key={slot}
                  aria-label={`Salesperson slot ${slot + 1}`}
                  value={sps[slot] || ''}
                  onChange={(e: any) => setSlot(slot, e.target.value)}
                  error={(form.errors as any)[`salesperson_ids.${slot}`] || (slot === 0 ? form.errors.salesperson_ids : undefined)}
                >
                  <option value="">Slot {slot + 1}</option>
                  {(salespeople || []).map((s: any) => (
                    <option key={s.id} value={s.id} disabled={sps.some((v, idx) => idx !== slot && v === String(s.id))}>{s.name}</option>
                  ))}
                </Select>
              ))}
            </div>
          </div>

          {selectedOrder && (
            <div className="rounded-xl border border-indigo-200 bg-indigo-50/40 p-3 sm:p-4">
              <p className="text-xs font-medium text-slate-700">Pilih baris item dari SO <b>{selectedOrder.document_number}</b></p>
              <p className="mt-0.5 text-xs text-slate-500">Qty invoice otomatis dibatasi sisa SO. Baris yang dipilih akan terhubung ke item SO.</p>
              <div className="mt-3 flex flex-wrap gap-2">
                {(selectedOrder.items || []).map((it: any) => {
                  const factor = parseFloat(it.conversion_factor || '1') || 1;
                  const remaining = ((parseFloat(it.qty_base || '0') - parseFloat(it.invoiced_qty_base || '0')) / factor).toFixed(4).replace(/0+$/, '').replace(/\.$/, '');
                  return (
                    <button type="button" key={it.id} onClick={() => addOrderLine(it)} className="rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-left text-xs text-slate-700 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                      <span className="font-medium">{it.item?.code} — {it.item?.name}</span>
                      <span className="ml-1 text-slate-500">(sisa {remaining})</span>
                    </button>
                  );
                })}
                {(!selectedOrder.items || selectedOrder.items.length === 0) && <p className="text-xs text-slate-400">SO tidak memiliki item.</p>}
              </div>
            </div>
          )}

          <LinesEditor items={items} units={units} warehouses={warehouses} lines={lines} setLines={setLines} />
          {selectedOrder && <p className="text-xs text-slate-500">Untuk invoice dari SO, gunakan tombol item SO di atas agar baris terhubung ke item SO.</p>}

          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Total, pajak, dan alokasi pembayaran dihitung oleh sistem saat posting.</p>
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0}>Posting Penjualan</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="border-b border-slate-100 p-4">
          <form method="get" action="/sales/invoices" className="flex flex-col gap-2.5 sm:flex-row sm:items-end">
            <div className="min-w-0 flex-1">
              <div className="relative">
                <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                <input name="search" defaultValue={filters?.search || ''} placeholder="Cari nomor invoice / pelanggan..." aria-label="Cari invoice" className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
              </div>
            </div>
            <Select name="channel" defaultValue={filters?.channel || ''} aria-label="Filter channel" containerClassName="sm:w-40">
              <option value="">Semua Channel</option>
              <option value="pos">POS</option>
              <option value="backoffice">Backoffice</option>
            </Select>
            <div className="flex gap-2">
              <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Cari</Btn>
              {(filters?.search || filters?.channel) && <Link href="/sales/invoices" className={btnClass('outline')}>Reset</Link>}
            </div>
          </form>
        </div>
        <TableWrap>
          <Table className="min-w-[820px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Pelanggan</Th>
                <Th className="text-right">Total</Th>
                <Th className="text-right">Sisa</Th>
                <Th>Status</Th>
                <Th className="text-right">Struk</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={6}>
                    <Empty
                      title={filters?.search || filters?.channel ? 'Invoice tidak ditemukan' : 'Belum ada invoice penjualan'}
                      description={filters?.search || filters?.channel ? 'Coba ubah kata kunci atau reset filter.' : 'Posting invoice baru melalui formulir di atas atau melalui Kasir POS.'}
                    />
                  </td>
                </tr>
              )}
              {data.map((o: any) => (
                <Tr key={o.id}>
                  <Td>
                    <Link className="font-medium text-indigo-600 hover:text-indigo-800 hover:underline" href={`/sales/invoices/${o.id}`}>{o.document_number}</Link>
                    {o.channel === 'pos' && <Badge tone="indigo" className="ml-1.5">POS</Badge>}
                  </Td>
                  <Td>{o.customer_name || o.customer?.name || 'Pelanggan umum'}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(o.grand_total)}</Td>
                  <Td className="whitespace-nowrap text-right tabular-nums">{o.outstanding !== undefined ? `Rp ${fmtIDR(o.outstanding)}` : '—'}</Td>
                  <Td><StatusBadge status={o.payment_status} /></Td>
                  <Td className="text-right">
                    <a href={`/sales/invoices/${o.id}/receipt`} className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline">
                      <Printer className="h-3.5 w-3.5" /> Cetak Ulang
                    </a>
                  </Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
        <Pagination meta={meta} />
      </Card>
    </div>
  );
}
