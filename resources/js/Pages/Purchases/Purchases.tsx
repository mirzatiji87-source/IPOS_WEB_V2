import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge,
  Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { LinesEditor } from '../../Components/LineEditor';
import { fmtIDR } from '../../lib/utils';

export default function Purchases({ purchases, suppliers, items, warehouses, units, orders, filters }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), due_date: '', supplier_id: '', purchase_order_id: '', warehouse_id: '', invoice_number: '', tax_code: '', note: '', items: lines });
  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, items: lines }));
    form.post('/purchases/invoices', { preserveScroll: true, onSuccess: () => setLines([]) });
  };
  const data = purchases?.data ?? [];
  const meta = purchases?.meta;
  const selectedOrder = (orders || []).find((o: any) => String(o.id) === String(form.data.purchase_order_id));
  const changeOrder = (value: string) => {
    const o = (orders || []).find((x: any) => String(x.id) === String(value));
    form.setData({ ...form.data, purchase_order_id: value, supplier_id: o?.supplier_id ? String(o.supplier_id) : form.data.supplier_id, warehouse_id: o?.warehouse_id ? String(o.warehouse_id) : form.data.warehouse_id });
    setLines([]);
  };
  const addOrderLine = (it: any) => {
    const factor = parseFloat(it.conversion_factor || '1') || 1;
    const remaining = (parseFloat(it.qty_base || '0') - parseFloat(it.received_qty_base || '0')) / factor;
    const qty = remaining > 0 ? remaining.toFixed(4).replace(/0+$/, '').replace(/\.$/, '') : '1';
    setLines([...lines, { item_id: String(it.item_id), purchase_order_item_id: String(it.id), unit_id: it.unit_id ? String(it.unit_id) : '', warehouse_id: '', qty_unit: qty, unit_price: String(it.unit_price ?? '0'), discount_percent: String(it.discount_percent ?? '0'), serial_numbers: '' }]);
  };
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Pembelian — iPOS Web V2" />
      <PageHeader
        title="Pembelian"
        subtitle="Posting pembelian menambah stok item INV dan mencatat hutang bila kredit. DP PO dialokasikan FIFO."
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Dokumen Pembelian</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Input label="Jatuh Tempo" type="date" value={form.data.due_date} onChange={(e: any) => form.setData('due_date', e.target.value)} error={form.errors.due_date} />
            <Select label="Supplier" required value={form.data.supplier_id} onChange={(e: any) => form.setData('supplier_id', e.target.value)} error={form.errors.supplier_id}>
              <option value="">— Pilih supplier —</option>
              {(suppliers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="Dari PO (opsional)" value={form.data.purchase_order_id} onChange={(e: any) => changeOrder(e.target.value)} error={form.errors.purchase_order_id}>
              <option value="">— Tanpa PO —</option>
              {(orders || []).map((s: any) => <option key={s.id} value={s.id}>{s.document_number}</option>)}
            </Select>
            <Select label="Gudang" required value={form.data.warehouse_id} onChange={(e: any) => form.setData('warehouse_id', e.target.value)} error={form.errors.warehouse_id}>
              <option value="">— Pilih gudang —</option>
              {(warehouses || []).map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </Select>
            <Input label="No. Faktur Supplier" value={form.data.invoice_number} onChange={(e: any) => form.setData('invoice_number', e.target.value)} error={form.errors.invoice_number} placeholder="Nomor faktur dari supplier" />
            <Input label="Kode Pajak" value={form.data.tax_code} onChange={(e: any) => form.setData('tax_code', e.target.value)} error={form.errors.tax_code} placeholder="mis. PPN11 (konfigurasi)" />
          </div>

          {selectedOrder && (
            <div className="rounded-xl border border-indigo-200 bg-indigo-50/40 p-3 sm:p-4">
              <p className="text-xs font-medium text-slate-700">Pilih baris item dari PO <b>{selectedOrder.document_number}</b></p>
              <p className="mt-0.5 text-xs text-slate-500">Qty penerimaan otomatis dibatasi sisa PO. Baris yang dipilih akan terhubung ke item PO.</p>
              <div className="mt-3 flex flex-wrap gap-2">
                {(selectedOrder.items || []).map((it: any) => {
                  const factor = parseFloat(it.conversion_factor || '1') || 1;
                  const remaining = ((parseFloat(it.qty_base || '0') - parseFloat(it.received_qty_base || '0')) / factor).toFixed(4).replace(/0+$/, '').replace(/\.$/, '');
                  return (
                    <button type="button" key={it.id} onClick={() => addOrderLine(it)} className="rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-left text-xs text-slate-700 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                      <span className="font-medium">{it.item?.code} — {it.item?.name}</span>
                      <span className="ml-1 text-slate-500">(sisa {remaining})</span>
                    </button>
                  );
                })}
                {(!selectedOrder.items || selectedOrder.items.length === 0) && <p className="text-xs text-slate-400">PO tidak memiliki item.</p>}
              </div>
            </div>
          )}

          <LinesEditor items={items} units={units} warehouses={warehouses} lines={lines} setLines={setLines} priceLabel="Harga Beli" />
          {selectedOrder && <p className="text-xs text-slate-500">Untuk pembelian dari PO, gunakan tombol item PO di atas agar baris terhubung ke item PO.</p>}

          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Total, pajak, dan status pembayaran dihitung sistem saat posting.</p>
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0}>Posting Pembelian</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="border-b border-slate-100 p-4">
          <form method="get" action="/purchases/invoices" className="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div className="relative min-w-0 flex-1">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input name="search" defaultValue={filters?.search || ''} placeholder="Cari nomor pembelian / supplier..." aria-label="Cari pembelian" className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
            <div className="flex gap-2">
              <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Cari</Btn>
              {filters?.search && <Link href="/purchases/invoices" className={btnClass('outline')}>Reset</Link>}
            </div>
          </form>
        </div>
        <TableWrap>
          <Table className="min-w-[760px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Supplier</Th>
                <Th className="text-right">Total</Th>
                <Th>Status Bayar</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={4}>
                    <Empty
                      title={filters?.search ? 'Pembelian tidak ditemukan' : 'Belum ada dokumen pembelian'}
                      description={filters?.search ? 'Coba gunakan kata kunci lain atau reset pencarian.' : 'Posting pembelian pertama melalui formulir di atas.'}
                    />
                  </td>
                </tr>
              )}
              {data.map((o: any) => (
                <Tr key={o.id}>
                  <Td><Link className="font-medium text-indigo-600 hover:text-indigo-800 hover:underline" href={`/purchases/invoices/${o.id}`}>{o.document_number}</Link></Td>
                  <Td>{o.supplier_name || o.supplier?.name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(o.grand_total)}</Td>
                  <Td><StatusBadge status={o.payment_status} /></Td>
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
