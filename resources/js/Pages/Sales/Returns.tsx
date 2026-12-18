import { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Plus, RefreshCcw } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';
import { LinesEditor } from '../../Components/LineEditor';
import { fmtIDR } from '../../lib/utils';

export default function Returns({ returns, customers, invoices, items = [] }: any) {
  const [lines, setLines] = useState<any[]>([]);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), customer_id: '', sales_invoice_id: '', refund_method: 'credit_memo', reason: '', items: lines });
  const selectedInvoice = (invoices || []).find((inv: any) => String(inv.id) === String(form.data.sales_invoice_id));
  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, items: lines }));
    form.post('/sales/returns', { preserveScroll: true, onSuccess: () => { setLines([]); } });
  };
  const data = returns?.data ?? [];
  const meta = returns?.meta;
  const changeInvoice = (value: string) => {
    const inv = (invoices || []).find((x: any) => String(x.id) === String(value));
    form.setData({ ...form.data, sales_invoice_id: value, customer_id: inv?.customer_id ? String(inv.customer_id) : form.data.customer_id });
    setLines([]);
  };
  const addInvoiceLine = (it: any) => {
    setLines([...lines, { item_id: String(it.item_id), sales_invoice_item_id: String(it.id), unit_id: it.unit_id ? String(it.unit_id) : '', qty_unit: '1', unit_price: String(it.unit_price ?? '0'), discount_percent: '0', serial_numbers: '' }]);
  };
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Retur Penjualan — iPOS Web V2" />
      <PageHeader
        title="Retur Penjualan"
        subtitle="Posting retur dari invoice atau retur umum. Qty retur dari invoice dibatasi sisa qty invoice dan refund mengikuti metode yang dipilih."
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><RefreshCcw className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Retur Penjualan</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Pelanggan" value={form.data.customer_id} onChange={(e: any) => form.setData('customer_id', e.target.value)} error={form.errors.customer_id}>
              <option value="">— Pilih pelanggan —</option>
              {(customers || []).map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </Select>
            <Select label="Dari Invoice (opsional)" value={form.data.sales_invoice_id} onChange={(e: any) => changeInvoice(e.target.value)} error={form.errors.sales_invoice_id}>
              <option value="">— Retur umum / tanpa invoice —</option>
              {(invoices || []).map((s: any) => <option key={s.id} value={s.id}>{s.document_number} — {s.customer_name || 'Umum'}</option>)}
            </Select>
            <Select label="Refund via" value={form.data.refund_method} onChange={(e: any) => form.setData('refund_method', e.target.value)} error={form.errors.refund_method}>
              <option value="credit_memo">Credit Memo (Customer Credit)</option>
              <option value="cash">Tunai</option>
              <option value="e_money">E-Money</option>
              <option value="bank_transfer">Transfer</option>
            </Select>
            <Input label="Alasan Retur" value={form.data.reason} onChange={(e: any) => form.setData('reason', e.target.value)} error={form.errors.reason} placeholder="Contoh: barang rusak / salah kirim" containerClassName="sm:col-span-2" />
          </div>

          {selectedInvoice && (
            <div className="rounded-xl border border-indigo-200 bg-indigo-50/40 p-3 sm:p-4">
              <p className="text-xs font-medium text-slate-700">Pilih baris item dari invoice <b>{selectedInvoice.document_number}</b></p>
              <p className="mt-0.5 text-xs text-slate-500">Qty retur dibatasi sisa qty invoice. Baris akan terhubung ke item invoice.</p>
              <div className="mt-3 flex flex-wrap gap-2">
                {(selectedInvoice.items || []).map((it: any) => {
                  const remaining = (parseFloat(it.qty_base || '0') - parseFloat(it.returned_qty_base || '0')).toFixed(4).replace(/0+$/, '').replace(/\.$/, '');
                  return (
                    <button type="button" key={it.id} onClick={() => addInvoiceLine(it)} className="rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-left text-xs text-slate-700 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50">
                      <span className="font-medium">{it.item?.code} — {it.item?.name}</span>
                      <span className="ml-1 text-slate-500">(sisa {remaining})</span>
                    </button>
                  );
                })}
                {(!selectedInvoice.items || selectedInvoice.items.length === 0) && <p className="text-xs text-slate-400">Invoice tidak memiliki item.</p>}
              </div>
            </div>
          )}

          <LinesEditor items={items} lines={lines} setLines={setLines} />
          {selectedInvoice && <p className="text-xs text-slate-500">Untuk retur dari invoice, gunakan tombol item invoice di atas agar baris terhubung ke item invoice.</p>}

          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Nilai retur dan alokasi refund dihitung oleh sistem saat posting.</p>
            <Btn type="submit" loading={form.processing} disabled={lines.length === 0} icon={<Plus className="h-4 w-4" />}>Posting Retur</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Retur Penjualan</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} dokumen</span>
        </div>
        <TableWrap>
          <Table className="min-w-[760px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Tanggal</Th>
                <Th>Pelanggan</Th>
                <Th>Invoice Asal</Th>
                <Th className="text-right">Total</Th>
                <Th>Refund</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={6}>
                    <Empty title="Belum ada retur penjualan" description="Retur yang diposting akan tampil di tabel ini." />
                  </td>
                </tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td className="font-medium text-slate-800">{r.document_number}</Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(r.transaction_date || '').slice(0, 10) || '—'}</Td>
                  <Td>{r.customer?.name || r.customer_name || 'Umum'}</Td>
                  <Td>{r.sales_invoice?.document_number || r.salesInvoice?.document_number || '—'}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(r.grand_total)}</Td>
                  <Td><StatusBadge status={r.refund_method} /></Td>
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
