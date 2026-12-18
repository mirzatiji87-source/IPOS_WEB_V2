import { Head, useForm } from '@inertiajs/react';
import { Plus, Scale } from 'lucide-react';
import {
  Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

export default function Openings({ openings, accounts }: any) {
  const form = useForm({ account_id: '', balance_date: new Date().toISOString().slice(0, 10), debit: '', credit: '', notes: '' });
  const submit = (e: any) => {
    e.preventDefault();
    form.post('/accounting/openings', {
      preserveScroll: true,
      onSuccess: () => form.reset('account_id', 'debit', 'credit', 'notes'),
    });
  };
  const data = openings?.data ?? [];
  const meta = openings?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;

  return (
    <div className="space-y-5">
      <Head title="Saldo Awal Perkiraan — iPOS Web V2" />
      <PageHeader
        title="Saldo Awal Perkiraan"
        subtitle="Tetapkan saldo awal akun per tanggal neraca. Dipakai laporan neraca saldo, buku besar, dan neraca."
        icon={<Scale className="h-4 w-4" />}
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Tambah Saldo Awal</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <Select label="Akun" required value={form.data.account_id} onChange={(e: any) => form.setData('account_id', e.target.value)} error={form.errors.account_id} containerClassName="lg:col-span-2">
              <option value="">— Pilih akun —</option>
              {(accounts || []).map((a: any) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>)}
            </Select>
            <Input label="Tanggal Saldo" type="date" required value={form.data.balance_date} onChange={(e: any) => form.setData('balance_date', e.target.value)} error={form.errors.balance_date} />
            <Input label="Debit" type="number" inputMode="decimal" min="0" step="0.01" value={form.data.debit} onChange={(e: any) => form.setData('debit', e.target.value)} error={form.errors.debit} placeholder="0" />
            <Input label="Kredit" type="number" inputMode="decimal" min="0" step="0.01" value={form.data.credit} onChange={(e: any) => form.setData('credit', e.target.value)} error={form.errors.credit} placeholder="0" />
            <Input label="Catatan" value={form.data.notes} onChange={(e: any) => form.setData('notes', e.target.value)} error={form.errors.notes} placeholder="Catatan (opsional)" containerClassName="sm:col-span-2 lg:col-span-4" />
            <div className="flex items-end">
              <Btn type="submit" loading={form.processing} disabled={form.processing} className="w-full">Simpan</Btn>
            </div>
          </div>
        </form>
      </Card>

      <Card>
        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <h2 className="text-sm font-semibold text-slate-800">Daftar Saldo Awal</h2>
          <span className="text-xs text-slate-400">{meta?.total ?? data.length} baris</span>
        </div>
        <TableWrap>
          <Table className="min-w-[760px]">
            <Thead>
              <tr><Th>Akun</Th><Th>Tanggal Saldo</Th><Th className="text-right">Debit</Th><Th className="text-right">Kredit</Th><Th>Catatan</Th></tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr><td colSpan={5}><Empty title="Belum ada saldo awal" description="Tambahkan saldo awal akun melalui formulir di atas." /></td></tr>
              )}
              {data.map((o: any) => (
                <Tr key={o.id}>
                  <Td>
                    <span className="font-mono text-xs text-slate-500">{o.account?.code}</span> — <span className="font-medium text-slate-800">{o.account?.name || '—'}</span>
                  </Td>
                  <Td className="whitespace-nowrap text-slate-500">{String(o.balance_date || '').slice(0, 10)}</Td>
                  <Td className="text-right tabular-nums">{Number(o.debit) !== 0 ? `Rp ${fmtIDR(o.debit)}` : '—'}</Td>
                  <Td className="text-right tabular-nums">{Number(o.credit) !== 0 ? `Rp ${fmtIDR(o.credit)}` : '—'}</Td>
                  <Td className="text-slate-500">{o.notes || '—'}</Td>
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
