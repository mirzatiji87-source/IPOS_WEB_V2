import { Head, Link, useForm } from '@inertiajs/react';
import { Search, Wallet } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Textarea, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

export default function SupplierPayments({ payments, suppliers, orders, banks, filters }: any) {
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), supplier_id: '', purchase_order_id: '', method: 'cash', bank_id: '', reference: '', amount: '', note: '' });
  const submit = (e: any) => {
    e.preventDefault();
    form.post('/purchases/supplier-payments', { preserveScroll: true, onSuccess: () => form.reset('amount', 'reference', 'note') });
  };
  const data = payments?.data ?? [];
  const meta = payments?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Pembayaran Hutang Supplier — iPOS Web V2" />
      <PageHeader
        title="Pembayaran Hutang Supplier"
        subtitle="Tanpa PO: pembayaran dialokasikan FIFO ke tagihan terbuka. Dengan PO: pembayaran dicatat sebagai DP PO."
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Wallet className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Catat Pembayaran Supplier</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Supplier" required value={form.data.supplier_id} onChange={(e: any) => form.setData('supplier_id', e.target.value)} error={form.errors.supplier_id}>
              <option value="">— Pilih supplier —</option>
              {(suppliers || []).map((s: any) => <option key={s.id} value={s.id}>{s.code} — {s.name}</option>)}
            </Select>
            <Select label="DP untuk PO (opsional)" value={form.data.purchase_order_id} onChange={(e: any) => form.setData('purchase_order_id', e.target.value)} error={form.errors.purchase_order_id}>
              <option value="">— Bukan DP / bayar tagihan —</option>
              {(orders || []).map((s: any) => <option key={s.id} value={s.id}>{s.document_number}</option>)}
            </Select>
            <Select label="Metode" value={form.data.method} onChange={(e: any) => form.setData('method', e.target.value)} error={form.errors.method}>
              <option value="cash">Tunai</option>
              <option value="bank_transfer">Transfer Bank</option>
              <option value="card">Kartu</option>
              <option value="e_money">E-Money (catatan)</option>
              <option value="other">Lainnya</option>
            </Select>
            <Select label="Bank (opsional)" value={form.data.bank_id} onChange={(e: any) => form.setData('bank_id', e.target.value)} error={form.errors.bank_id}>
              <option value="">— Pilih bank —</option>
              {(banks || []).map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
            </Select>
            <Input label="Referensi (opsional)" value={form.data.reference} onChange={(e: any) => form.setData('reference', e.target.value)} error={form.errors.reference} placeholder="No. referensi / bukti" />
            <Input label="Jumlah (Rp)" type="number" inputMode="decimal" step="0.01" min="0" required value={form.data.amount} onChange={(e: any) => form.setData('amount', e.target.value)} error={form.errors.amount} placeholder="0" />
            <div className="flex items-end">
              <Btn type="submit" loading={form.processing} className="w-full">Catat Bayar</Btn>
            </div>
            <Textarea label="Catatan (opsional)" rows={2} value={form.data.note} onChange={(e: any) => form.setData('note', e.target.value)} error={form.errors.note} containerClassName="sm:col-span-2 lg:col-span-4" />
          </div>
        </form>
      </Card>

      <Card>
        <div className="border-b border-slate-100 p-4">
          <form method="get" action="/purchases/supplier-payments" className="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div className="relative min-w-0 flex-1">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input name="search" defaultValue={filters?.search || ''} placeholder="Cari nomor pembayaran..." aria-label="Cari pembayaran" className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
            <div className="flex gap-2">
              <Btn type="submit" variant="dark" icon={<Search className="h-4 w-4" />}>Cari</Btn>
              {filters?.search && <Link href="/purchases/supplier-payments" className={btnClass('outline')}>Reset</Link>}
            </div>
          </form>
        </div>
        <TableWrap>
          <Table className="min-w-[680px]">
            <Thead>
              <tr>
                <Th>Nomor</Th>
                <Th>Tanggal</Th>
                <Th>Supplier</Th>
                <Th>Metode</Th>
                <Th className="text-right">Jumlah</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={5}>
                    <Empty
                      title={filters?.search ? 'Pembayaran tidak ditemukan' : 'Belum ada pembayaran supplier'}
                      description={filters?.search ? 'Coba gunakan kata kunci lain atau reset pencarian.' : 'Pembayaran yang dicatat akan tampil di sini.'}
                    />
                  </td>
                </tr>
              )}
              {data.map((p: any) => (
                <Tr key={p.id}>
                  <Td className="font-medium text-slate-800">{p.document_number}</Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(p.transaction_date || '').slice(0, 10) || '—'}</Td>
                  <Td>{p.supplier?.name || '—'}</Td>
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
