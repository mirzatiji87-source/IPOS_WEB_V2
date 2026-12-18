import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Plus, RefreshCcw } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';
import { LinesEditor } from '../../Components/LineEditor';
import { fmtIDR } from '../../lib/utils';

export default function PurchaseReturns({ returns, suppliers, purchases, items = [] }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const [purchaseId, setPurchaseId] = useState('');
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), supplier_id: '', purchase_id: '', reason: '', items: lines });
  const selectedPurchase = (purchases || []).find((p: any) => String(p.id) === String(purchaseId));
  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, purchase_id: purchaseId || undefined, items: lines }));
    form.post('/purchases/returns', { preserveScroll: true, onSuccess: () => { setLines([]); setPurchaseId(''); } });
  };
  const data = returns?.data ?? [];
  const meta = returns?.meta;
  const changePurchase = (value: string) => {
    const p = (purchases || []).find((x: any) => String(x.id) === String(value));
    setPurchaseId(value);
    if (p?.supplier_id) form.setData('supplier_id', String(p.supplier_id));
    setLines([]);
  };
  const addPurchaseLine = (it: any) => {
    setLines([...lines, { item_id: String(it.item_id), purchase_item_id: String(it.id), unit_id: it.unit_id ? String(it.unit_id) : '', qty_unit: '1', unit_price: String(it.unit_price ?? '0'), discount_percent: '0', serial_numbers: '' }]);
  };
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Retur Pembelian — iPOS Web V2" />
      <PageHeader
        title="Retur Pembelian"
        subtitle="Retur ke supplier dari dokumen pembelian posted atau retur umum. Qty retur dibatasi sisa qty pembelian."
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><RefreshCcw className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Retur Pembelian</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Supplier" required value={form.data.supplier_id} onChange={(e: any) => form.setData('supplier_id', e.target.value)} error={form.errors.supplier_id}>
              <option value="">— Pilih supplier —</option>
              {(suppliers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="Dari Pembelian (opsional)" value={purchaseId} onChange={(e: any) => changePurchase(e.target.value)} error={form.errors.purchase_id}>
              <option value="">— Retur umum / tanpa pembelian —</option>
              {(purchases || []).map((s: any) => <option key={s.id} value={s.id}>{s.document_number}</option>)}
            </Select>
            <Input label="Alasan Retur" value={form.data.reason} onChange={(e: any) => form.setData('reason', e.target.value)} error={form.errors.reason} placeholder="Contoh: barang cacat / tidak sesuai" />
          </div>

          {selectedPurchase && (
            <div className="rounded-xl border border-indigo-200 bg-indigo-50/40 p-3 sm:p-4">
              <p className="text-xs font-medium text-slate-700">Pilih baris item dari pembelian <b>{selectedPurchase.document_number}</b></p>
              <p className="mt-0.5 text-xs text-slate-500">Qty retur dibatasi sisa qty pembelian. Baris akan terhubung ke item pembelian.</p>
              <div className="mt-3 flex flex-wrap gap-2">
                {(selectedPurchase.items || []).map((it: any) => {
                  const remaining = (parseFloat(it.qty_base || '0') - parseFloat(it.returned_qty_base || '0')).toFixed(4).replace(/0+$/, '').replace(/\.$/, '');
                  return (
                    <button type="button" key={it.id} onClick={() => addPurchaseLine(it)} className="rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-left text-xs text-slate-700 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                      <span className="font-medium">{it.item?.code} — {it.item?.name}</span>
                      <span className="ml-1 text-slate-500">(sisa {remaining})</span>
                    </button>
                  );
                })}
                {(!selectedPurchase.items || selectedPurchase.items.length === 0) && <p className="text-xs text-slate-400">Pembelian tidak memiliki item.</p>}
              </div>
            </div>
          )}

          <LinesEditor items={items} lines={lines} setLines={setLines} priceLabel="Harga Beli" />
          {selectedPurchase && <p className="text-xs text-slate-500">Untuk retur dari pembelian, gunakan tombol item pembelian di atas agar baris terhubung ke item pembelian.</p>}

          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Nilai retur dan pengurangan hutang/stok dihitung sistem saat posting.</p>
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0} icon={<Plus className="h-4 w-4" />}>Posting Retur</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Retur Pembelian</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} dokumen</span>
        </div>
        <TableWrap>
          <Table className="min-w-[720px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Tanggal</Th>
                <Th>Supplier</Th>
                <Th className="text-right">Total</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={4}>
                    <Empty title="Belum ada retur pembelian" description="Retur yang diposting akan tampil di tabel ini." />
                  </td>
                </tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td className="font-medium text-slate-800">{r.document_number}</Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(r.transaction_date || '').slice(0, 10) || '—'}</Td>
                  <Td>{r.supplier?.name || r.supplier_name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right font-semibold tabular-nums">Rp {fmtIDR(r.grand_total)}</Td>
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
