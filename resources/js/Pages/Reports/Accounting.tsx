import { Head, usePage } from '@inertiajs/react';
import { Calculator, Download } from 'lucide-react';
import {
  Badge, Card, Empty, PageHeader, SectionCard, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { ReportFilters, buildQuery } from '../../Components/ReportFilters';
import { fmtIDR } from '../../lib/utils';

export default function AccountingReport({ gl, trialBalance, incomeStatement, balanceSheet, accounts, filters }: any) {
  const page = usePage();
  const params = new URLSearchParams((page.url.split('?')[1] || ''));
  const accountId = params.get('account_id') || '';
  const q = buildQuery(filters, { account_id: accountId });

  return (
    <div className="space-y-5">
      <Head title="Laporan Akuntansi — iPOS Web V2" />
      <PageHeader
        title="Laporan Akuntansi"
        subtitle={`Neraca saldo, laba rugi, neraca, dan buku besar periode ${filters?.from || '—'} s.d. ${filters?.to || '—'}.`}
        icon={<Calculator className="h-4 w-4" />}
        action={(
          <>
            <a className={btnClass('outline')} href={`/reports/export/trial-balance?${q}`}><Download className="h-4 w-4" /> Export Neraca Saldo (CSV)</a>
            <a className={btnClass('outline')} href={`/reports/export/gl?${q}`}><Download className="h-4 w-4" /> Export Buku Besar (CSV)</a>
          </>
        )}
      />
      <ReportFilters filters={filters}>
        <Select label="Akun Buku Besar" name="account_id" defaultValue={accountId} containerClassName="sm:w-56">
          <option value="">Semua Akun</option>
          {(accounts || []).map((a: any) => <option key={a.id} value={a.id}>{a.code} — {a.name}</option>)}
        </Select>
      </ReportFilters>

      <div className="grid gap-4 lg:grid-cols-2">
        <SectionCard
          title="Neraca Saldo"
          action={trialBalance?.balanced ? <Badge tone="green">Seimbang</Badge> : <Badge tone="red">TIDAK SEIMBANG</Badge>}
          bodyClassName="p-0"
        >
          <div className="grid grid-cols-2 gap-3 border-b border-slate-100 px-4 py-3 text-sm">
            <div><p className="text-xs text-slate-500">Total Debit</p><p className="font-semibold tabular-nums text-slate-800">Rp {fmtIDR(trialBalance?.total_debit)}</p></div>
            <div><p className="text-xs text-slate-500">Total Kredit</p><p className="font-semibold tabular-nums text-slate-800">Rp {fmtIDR(trialBalance?.total_credit)}</p></div>
          </div>
          {(trialBalance?.rows || []).length === 0 ? (
            <Empty title="Belum ada saldo" description="Tidak ada mutasi akun pada periode ini." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[440px]">
                <Thead><tr><Th>Akun</Th><Th className="text-right">Debit</Th><Th className="text-right">Kredit</Th></tr></Thead>
                <Tbody>
                  {trialBalance.rows.map((r: any) => (
                    <Tr key={r.account.id}>
                      <Td><span className="font-mono text-xs text-slate-500">{r.account.code}</span> — {r.account.name}</Td>
                      <Td className="text-right tabular-nums">{fmtIDR(r.debit_balance)}</Td>
                      <Td className="text-right tabular-nums">{fmtIDR(r.credit_balance)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title="Laba Rugi" subtitle="Omzet bukan laba. HPP dihitung dari FIFO ledger.">
          <dl className="space-y-1.5 text-sm">
            <div className="flex items-center justify-between gap-2"><dt className="text-slate-600">Pendapatan</dt><dd className="tabular-nums">Rp {fmtIDR(incomeStatement?.revenue_total)}</dd></div>
            <div className="flex items-center justify-between gap-2"><dt className="text-slate-600">HPP</dt><dd className="tabular-nums">Rp {fmtIDR(incomeStatement?.cogs_total)}</dd></div>
            <div className="flex items-center justify-between gap-2 border-t border-slate-100 pt-1.5"><dt className="font-medium text-slate-700">Laba Kotor</dt><dd className="font-medium tabular-nums">Rp {fmtIDR(incomeStatement?.gross_profit)}</dd></div>
            <div className="flex items-center justify-between gap-2"><dt className="text-slate-600">Beban</dt><dd className="tabular-nums">Rp {fmtIDR(incomeStatement?.expense_total)}</dd></div>
            <div className="mt-1 flex items-center justify-between gap-2 rounded-lg bg-indigo-50 px-3 py-2"><dt className="font-semibold text-indigo-900">Laba Bersih</dt><dd className="font-semibold tabular-nums text-indigo-900">Rp {fmtIDR(incomeStatement?.net_profit)}</dd></div>
          </dl>
        </SectionCard>

        <SectionCard
          title="Neraca"
          action={balanceSheet?.balanced ? <Badge tone="green">Seimbang</Badge> : <Badge tone="red">TIDAK SEIMBANG</Badge>}
        >
          <dl className="space-y-1.5 text-sm">
            <div className="flex items-center justify-between gap-2"><dt className="text-slate-600">Total Aset</dt><dd className="font-medium tabular-nums">Rp {fmtIDR(balanceSheet?.assets_total)}</dd></div>
            <div className="flex items-center justify-between gap-2"><dt className="text-slate-600">Liabilitas + Ekuitas + Laba Tahun Berjalan</dt><dd className="font-medium tabular-nums">Rp {fmtIDR(balanceSheet?.liability_equity_total)}</dd></div>
          </dl>
        </SectionCard>

        <SectionCard title="Buku Besar" bodyClassName="p-0">
          {(gl || []).length === 0 ? (
            <Empty title="Belum ada mutasi buku besar" description="Pilih akun lain atau ubah periode laporan." className="py-8" />
          ) : (
            <ul className="divide-y divide-slate-100">
              {(gl || []).map((g: any) => (
                <li key={g.account.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm">
                  <span className="font-medium text-slate-800"><span className="font-mono text-xs text-slate-500">{g.account.code}</span> — {g.account.name}</span>
                  <span className="text-xs text-slate-500 tabular-nums">Mutasi D Rp {fmtIDR(g.total_debit)} / K Rp {fmtIDR(g.total_credit)}</span>
                </li>
              ))}
            </ul>
          )}
        </SectionCard>
      </div>
    </div>
  );
}
