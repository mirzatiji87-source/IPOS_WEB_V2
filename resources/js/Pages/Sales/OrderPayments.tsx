import { Head, useForm } from '@inertiajs/react';
import { Wallet } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Textarea, Th, Thead, Tr,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

export default function OrderPayments({ payments, customers, orders, banks }: any) {
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), sales_order_id: '', customer_id: '', method: 'cash', bank_id: '', reference: '', amount: '', note: '' });
  const submit = (e: any) => {
    e.preventDefault();
    form.post('/sales/order-payments', { preserveScroll: true, onSuccess: () => form.reset('amount', 'reference', 'note') });
  };
  const data = payments?.data ?? [];
  const meta = payments?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="DP Penjualan — iPOS Web V2" />
      <PageHeader
        title="DP Penjualan"
        subtitle="Catat uang muka pelanggan. DP dialokasi FIFO ke invoice berikutnya berdasarkan posted_at lalu id dokumen."
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Wallet className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Catat DP Baru</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Dari SO (opsional)" value={form.data.sales_order_id} onChange={(e: any) => form.setData('sales_order_id', e.target.value)} error={form.errors.sales_order_id}>
              <option value="">— Umum / tanpa SO —</option>
              {(orders || []).map((s: any) => <option key={s.id} value={s.id}>{s.document_number}</option>)}
            </Select>
            <Select label="Pelanggan" required value={form.data.customer_id} onChange={(e: any) => form.setData('customer_id', e.target.value)} error={form.errors.customer_id}>
              <option value="">— Pilih pelanggan —</option>
              {(customers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="Metode" value={form.data.method} onChange={(e: any) => form.setData('method', e.target.value)} error={form.errors.method}>
              <option value="cash">Tunai</option>
              <option value="bank_transfer">Transfer</option>
              <option value="card">Kartu</option>
              <option value="e_money">E-Money</option>
            </Select>
            <Input label="Jumlah (Rp)" type="number" inputMode="decimal" step="0.01" min="0" required value={form.data.amount} onChange={(e: any) => form.setData('amount', e.target.value)} error={form.errors.amount} placeholder="0" />
            <Select label="Bank (opsional)" value={form.data.bank_id} onChange={(e: any) => form.setData('bank_id', e.target.value)} error={form.errors.bank_id}>
              <option value="">— Pilih bank —</option>
              {(banks || []).map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
            </Select>
            <Input label="Referensi (opsional)" value={form.data.reference} onChange={(e: any) => form.setData('reference', e.target.value)} error={form.errors.reference} placeholder="No. referensi / bukti" />
            <div className="flex items-end">
              <Btn type="submit" loading={form.processing} className="w-full">Catat DP</Btn>
            </div>
            <Textarea label="Catatan (opsional)" rows={2} value={form.data.note} onChange={(e: any) => form.setData('note', e.target.value)} error={form.errors.note} containerClassName="sm:col-span-2 lg:col-span-4" />
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Riwayat DP Penjualan</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} pembayaran</span>
        </div>
        <TableWrap>
          <Table className="min-w-[680px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Tanggal</Th>
                <Th>Pelanggan</Th>
                <Th>Metode</Th>
                <Th className="text-right">Jumlah</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={5}>
                    <Empty title="Belum ada DP penjualan" description="DP yang dicatat akan muncul di sini dan otomatis teralokasi ke invoice." />
                  </td>
                </tr>
              )}
              {data.map((p: any) => (
                <Tr key={p.id}>
                  <Td className="font-medium text-slate-800">{p.document_number}</Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(p.transaction_date || '').slice(0, 10) || '—'}</Td>
                  <Td>{p.customer?.name || '—'}</Td>
                  <Td className="capitalize">{String(p.method || '—').replace(/_/g, ' ')}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(p.amount)}</Td>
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
