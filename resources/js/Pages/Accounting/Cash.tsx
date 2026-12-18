import { Head, useForm } from '@inertiajs/react';
import { ArrowLeftRight, Banknote, Plus } from 'lucide-react';
import {
  Alert, Badge, Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

const typeLabel: Record<string, string> = { in: 'Kas Masuk', out: 'Kas Keluar', transfer: 'Transfer Kas' };
const typeTone: Record<string, string> = { in: 'green', out: 'red', transfer: 'indigo' };

export default function Cash({ cash, accounts }: any) {
  const form = useForm({
    transaction_date: new Date().toISOString().slice(0, 10), type: 'in', account_id: '', counter_account_id: '',
    from_account_id: '', to_account_id: '', amount: '', memo: '', reference: '',
  });
  const submit = (e: any) => {
    e.preventDefault();
    form.post('/accounting/cash', {
      preserveScroll: true,
      onSuccess: () => form.reset('amount', 'memo', 'reference'),
    });
  };
  const data = cash?.data ?? [];
  const meta = cash?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;
  const opts = (accounts || []).map((a: any) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>);

  return (
    <div className="space-y-5">
      <Head title="Kas Masuk / Keluar — iPOS Web V2" />
      <PageHeader
        title="Kas Masuk / Keluar / Transfer"
        subtitle="Catat mutasi kas dan bank non-penjualan. Sales/Supplier Payment memiliki jalurnya sendiri — jangan lewat halaman ini."
        icon={<Banknote className="h-4 w-4" />}
      />
      <Alert tone="info">
        Transfer kas internal bukan pendapatan/biaya. Untuk pelunasan pelanggan gunakan modul Pembayaran Penjualan; untuk pelunasan supplier gunakan Pembayaran Supplier.
      </Alert>

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><ArrowLeftRight className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Posting Transaksi Kas</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Select label="Jenis" required value={form.data.type} onChange={(e: any) => form.setData('type', e.target.value)} error={form.errors.type}>
              <option value="in">Kas Masuk</option>
              <option value="out">Kas Keluar</option>
              <option value="transfer">Transfer Kas</option>
            </Select>
            <Select label="Akun Kas/Bank" required value={form.data.account_id} onChange={(e: any) => form.setData('account_id', e.target.value)} error={form.errors.account_id}>
              <option value="">— Pilih akun —</option>
              {opts}
            </Select>
            {form.data.type === 'transfer' ? (
              <>
                <Select label="Dari Akun (transfer)" required value={form.data.from_account_id} onChange={(e: any) => form.setData('from_account_id', e.target.value)} error={form.errors.from_account_id}>
                  <option value="">— Pilih akun asal —</option>
                  {opts}
                </Select>
                <Select label="Ke Akun (transfer)" required value={form.data.to_account_id} onChange={(e: any) => form.setData('to_account_id', e.target.value)} error={form.errors.to_account_id}>
                  <option value="">— Pilih akun tujuan —</option>
                  {opts}
                </Select>
              </>
            ) : (
              <Select label="Akun Lawan" required value={form.data.counter_account_id} onChange={(e: any) => form.setData('counter_account_id', e.target.value)} error={form.errors.counter_account_id}>
                <option value="">— Pilih akun lawan —</option>
                {opts}
              </Select>
            )}
            <Input label="Jumlah" type="number" inputMode="decimal" min="0" step="0.01" required value={form.data.amount} onChange={(e: any) => form.setData('amount', e.target.value)} error={form.errors.amount} placeholder="0" />
            <Input label="Referensi" value={form.data.reference} onChange={(e: any) => form.setData('reference', e.target.value)} error={form.errors.reference} placeholder="No. bukti / referensi (opsional)" />
            <Input label="Memo" value={form.data.memo} onChange={(e: any) => form.setData('memo', e.target.value)} error={form.errors.memo} placeholder="Keterangan (opsional)" containerClassName="sm:col-span-2" />
          </div>
          <div className="flex items-center justify-end border-t border-slate-100 pt-4">
            <Btn type="submit" loading={form.processing} icon={<Plus className="h-4 w-4" />}>{form.processing ? 'Memposting...' : 'Posting Kas'}</Btn>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Riwayat Transaksi Kas</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} transaksi</span>
        </div>
        <TableWrap>
          <Table className="min-w-[820px]">
            <Thead>
              <tr><Th>Nomor</Th><Th>Tanggal</Th><Th>Jenis</Th><Th>Akun</Th><Th className="text-right">Jumlah</Th><Th>Memo</Th><Th>Status</Th></tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={7}><Empty title="Belum ada transaksi kas" description="Transaksi kas yang diposting akan tercatat di sini." /></td></tr>
              )}
              {data.map((c: any) => (
                <Tr key={c.id}>
                  <Td className="font-medium text-slate-800">{c.document_number}</Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(c.transaction_date || '').slice(0, 10)}</Td>
                  <Td><Badge tone={typeTone[c.type] || 'slate'}>{typeLabel[c.type] || c.type}</Badge></Td>
                  <Td className="text-slate-700">
                    {c.type === 'transfer'
                      ? `${c.fromAccount?.name || (c.from_account_id ? `#${c.from_account_id}` : '—')} → ${c.toAccount?.name || (c.to_account_id ? `#${c.to_account_id}` : '—')}`
                      : <>{c.account?.name || '—'}{c.counterAccount?.name ? <span className="block text-xs text-slate-400">Lawan: {c.counterAccount.name}</span> : null}</>}
                  </Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(c.amount)}</Td>
                  <Td className="text-slate-500">{c.memo || '—'}{c.reference ? <span className="block text-xs text-slate-400">Ref: {c.reference}</span> : null}</Td>
                  <Td><StatusBadge status={c.status}>{c.status}</StatusBadge></Td>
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
