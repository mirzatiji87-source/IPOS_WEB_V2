import { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { BookOpen, Plus, RotateCcw, Trash2 } from 'lucide-react';
import {
  Badge, Btn, Card, Empty, FormError, Input, PageHeader, Pagination, Select, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass, useConfirm,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

const blankLine = () => ({ account_id: '', debit: '', credit: '' });
const num = (v: any) => { const x = parseFloat(String(v ?? '')); return Number.isFinite(x) ? x : 0; };

export default function Journals({ journals, filters, accounts = [] }: any) {
  const confirm = useConfirm();
  const [lines, setLines] = useState<any[]>([blankLine(), blankLine()]);
  const form = useForm({ transaction_date: new Date().toISOString().slice(0, 10), memo: '', lines: [] as any[] });
  const submit = (e: any) => {
    e.preventDefault();
    form.transform(() => ({ ...form.data, lines }));
    form.post('/accounting/journals', {
      preserveScroll: true,
      onSuccess: () => { setLines([blankLine(), blankLine()]); form.reset('memo'); },
    });
  };
  const upd = (i: number, k: string, v: string) => setLines(lines.map((l, x) => (x === i ? { ...l, [k]: v } : l)));
  const data = journals?.data ?? [];
  const meta = journals?.meta;
  const hasError = Object.keys(form.errors || {}).length > 0;
  const totalDebit = lines.reduce((s, l) => s + num(l.debit), 0);
  const totalCredit = lines.reduce((s, l) => s + num(l.credit), 0);
  const balanced = Math.abs(totalDebit - totalCredit) < 0.005 && totalDebit > 0;

  const reverse = async (j: any) => {
    const ok = await confirm({
      title: `Reversal jurnal ${j.document_number}?`,
      message: <>Sistem akan membuat jurnal balik bertanggal hari ini untuk jurnal sumber <b>{j.source_type}#{j.source_id}</b>.</>,
      confirmLabel: 'Reversal',
      tone: 'danger',
    });
    if (!ok) return;
    router.post(`/accounting/journals/${j.id}/reverse`, { transaction_date: new Date().toISOString().slice(0, 10) }, { preserveScroll: true });
  };

  return (
    <div className="space-y-5">
      <Head title="Jurnal Umum — iPOS Web V2" />
      <PageHeader
        title="Jurnal Umum"
        subtitle="Posting jurnal manual dengan debit = kredit. Jurnal otomatis dari transaksi juga tampil di daftar ini."
        icon={<BookOpen className="h-4 w-4" />}
      />

      <Card className="p-4 sm:p-5">
        <form onSubmit={submit} className="space-y-4">
          <div className="flex items-center gap-2 border-b border-slate-100 pb-3">
            <span className="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><Plus className="h-4 w-4" /></span>
            <h2 className="text-sm font-semibold text-slate-800">Buat Jurnal Manual</h2>
          </div>
          {hasError && <FormError errors={form.errors} />}
          <div className="grid gap-3 sm:grid-cols-2">
            <Input label="Tanggal" type="date" required value={form.data.transaction_date} onChange={(e: any) => form.setData('transaction_date', e.target.value)} error={form.errors.transaction_date} />
            <Input label="Memo" value={form.data.memo} onChange={(e: any) => form.setData('memo', e.target.value)} error={form.errors.memo} placeholder="Keterangan jurnal" />
          </div>

          <div className="space-y-2 border-t border-slate-100 pt-4">
            <div className="flex items-center justify-between">
              <h3 className="text-sm font-semibold text-slate-800">Baris Jurnal</h3>
              <span className="text-xs text-slate-400">{lines.length} baris</span>
            </div>
            {lines.map((l, i) => (
              <div key={i} className="grid gap-2 rounded-xl border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-12 sm:items-end">
                <Select label={`Akun baris ${i + 1}`} required value={l.account_id} onChange={(e: any) => upd(i, 'account_id', e.target.value)} error={(form.errors as any)[`lines.${i}.account_id`]} containerClassName="sm:col-span-5">
                  <option value="">— Pilih akun —</option>
                  {accounts.map((a: any) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>)}
                </Select>
                <Input label="Debit" type="number" inputMode="decimal" min="0" step="0.01" value={l.debit} onChange={(e: any) => upd(i, 'debit', e.target.value)} error={(form.errors as any)[`lines.${i}.debit`]} placeholder="0" containerClassName="sm:col-span-3" />
                <Input label="Kredit" type="number" inputMode="decimal" min="0" step="0.01" value={l.credit} onChange={(e: any) => upd(i, 'credit', e.target.value)} error={(form.errors as any)[`lines.${i}.credit`]} placeholder="0" containerClassName="sm:col-span-3" />
                <div className="sm:col-span-1">
                  <button type="button" onClick={() => setLines(lines.length > 2 ? lines.filter((_, x) => x !== i) : lines)} disabled={lines.length <= 2} className="inline-flex h-10 w-full items-center justify-center rounded-lg border border-slate-200 bg-white text-red-500 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-35 sm:w-10" aria-label="Hapus baris jurnal"><Trash2 className="h-4 w-4" /></button>
                </div>
              </div>
            ))}
            <div className="flex flex-wrap items-center justify-between gap-2">
              <Btn type="button" variant="outline" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={() => setLines([...lines, blankLine()])}>Tambah Baris</Btn>
              <div className="flex items-center gap-3 text-xs">
                <span className="text-slate-500">Debit <b className="tabular-nums text-slate-800">Rp {fmtIDR(totalDebit)}</b></span>
                <span className="text-slate-500">Kredit <b className="tabular-nums text-slate-800">Rp {fmtIDR(totalCredit)}</b></span>
                {balanced ? <Badge tone="green">Seimbang</Badge> : <Badge tone="amber">Belum seimbang</Badge>}
              </div>
            </div>
          </div>

          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
            <p className="text-xs text-slate-400">Total debit wajib sama dengan total kredit. Jurnal kosong ditolak.</p>
            <Btn type="submit" loading={form.processing} disabled={form.processing}>Posting Jurnal Manual</Btn>
          </div>
        </form>
      </Card>

      <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <h2 className="text-sm font-semibold text-slate-800">Daftar Jurnal <span className="ml-1 font-normal text-slate-400">({meta?.total ?? data.length})</span></h2>
        <form method="get" action="/accounting/journals" className="flex flex-wrap items-end gap-2">
          <Input aria-label="Dari tanggal" type="date" name="from" defaultValue={filters?.from || ''} containerClassName="w-36" />
          <Input aria-label="Sampai tanggal" type="date" name="to" defaultValue={filters?.to || ''} containerClassName="w-36" />
          <Btn type="submit" variant="outline" size="sm">Filter</Btn>
          {(filters?.from || filters?.to) && <a href="/accounting/journals" className={btnClass('ghost', 'sm')}>Reset</a>}
        </form>
      </div>

      <div className="space-y-3">
        {data.length === 0 && (
          <Card><Empty title="Belum ada jurnal" description="Jurnal manual atau otomatis dari transaksi akan tampil di sini." /></Card>
        )}
        {data.map((j: any) => (
          <Card key={j.id} className="overflow-hidden">
            <div className="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
              <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-semibold text-slate-800">{j.document_number}</span>
                  <StatusBadge status={j.status}>{j.status}</StatusBadge>
                  <span className="text-xs text-slate-500">{String(j.transaction_date || '').slice(0, 10)}</span>
                </div>
                <p className="mt-0.5 break-words text-xs text-slate-500">
                  Sumber <span className="font-mono">{j.source_type}#{j.source_id}</span>
                  {j.memo ? ` • ${j.memo}` : ''}
                </p>
              </div>
              <Btn onClick={() => reverse(j)} variant="outline" size="sm" className="border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100" icon={<RotateCcw className="h-3.5 w-3.5" />}>Reversal</Btn>
            </div>
            <TableWrap>
              <Table className="min-w-[560px]">
                <Thead>
                  <tr><Th>Akun</Th><Th className="text-right">Debit</Th><Th className="text-right">Kredit</Th></tr>
                </Thead>
                <Tbody>
                  {(j.lines || []).map((l: any) => (
                    <Tr key={l.id}>
                      <Td><span className="font-mono text-xs text-slate-500">{l.account?.code}</span> — <span className="font-medium text-slate-800">{l.account?.name || '—'}</span></Td>
                      <Td className="text-right tabular-nums text-slate-700">{num(l.debit) !== 0 ? `Rp ${fmtIDR(l.debit)}` : '—'}</Td>
                      <Td className="text-right tabular-nums text-slate-700">{num(l.credit) !== 0 ? `Rp ${fmtIDR(l.credit)}` : '—'}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          </Card>
        ))}
      </div>
      <Pagination meta={meta} />
    </div>
  );
}
