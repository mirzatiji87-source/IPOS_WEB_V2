import { Head } from '@inertiajs/react';
import { Download, Scale } from 'lucide-react';
import {
  Card, Empty, PageHeader, SectionCard, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { ReportFilters, buildQuery } from '../../Components/ReportFilters';
import { fmtIDR } from '../../lib/utils';

function Ledger({ title, ledger }: any) {
  if (!ledger) return null;
  const rows = ledger.rows || [];
  return (
    <SectionCard
      title={<>{title} {ledger.account ? <span className="font-normal text-slate-500">({ledger.account.code} {ledger.account.name})</span> : null}</>}
      bodyClassName="p-0"
      action={(
        <div className="flex flex-wrap gap-2 text-xs">
          <span className="rounded-lg bg-slate-100 px-2 py-1 text-slate-600">Saldo awal <b className="tabular-nums">Rp {fmtIDR(ledger.opening_balance)}</b></span>
          <span className="rounded-lg bg-indigo-50 px-2 py-1 text-indigo-700">Saldo akhir <b className="tabular-nums">Rp {fmtIDR(ledger.closing_balance)}</b></span>
        </div>
      )}
    >
      {rows.length === 0 ? (
        <Empty title="Tidak ada mutasi pada periode" description="Buku besar akun ini kosong untuk rentang tanggal yang dipilih." className="py-8" />
      ) : (
        <TableWrap>
          <Table className="min-w-[640px]">
            <Thead>
              <tr><Th>Tanggal</Th><Th>Sumber</Th><Th>Memo</Th><Th className="text-right">Debit</Th><Th className="text-right">Kredit</Th><Th className="text-right">Saldo</Th></tr>
            </Thead>
            <Tbody>
              {rows.map((r: any, i: number) => (
                <Tr key={i}>
                  <Td className="whitespace-nowrap text-slate-500">{r.date}</Td>
                  <Td><span className="font-mono text-xs text-slate-500">{r.source_type}</span> {r.source_number || ''}</Td>
                  <Td className="text-slate-700">{r.memo || '—'}</Td>
                  <Td className="text-right tabular-nums">{Number(r.debit) !== 0 ? fmtIDR(r.debit) : '—'}</Td>
                  <Td className="text-right tabular-nums">{Number(r.credit) !== 0 ? fmtIDR(r.credit) : '—'}</Td>
                  <Td className="text-right font-medium tabular-nums text-slate-800">{fmtIDR(r.balance)}</Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
      )}
    </SectionCard>
  );
}

export default function ReceivablesReport({ arAging, apAging, arPayments, apPayments, arLedger, apLedger, filters }: any) {
  const q = buildQuery(filters);
  return (
    <div className="space-y-5">
      <Head title="Laporan Hutang & Piutang — iPOS Web V2" />
      <PageHeader
        title="Laporan Hutang & Piutang"
        subtitle={`Aging piutang/hutang per ${filters?.to || '—'}, mutasi buku besar AR/AP, dan pembayaran periode ${filters?.from || '—'} s.d. ${filters?.to || '—'}.`}
        icon={<Scale className="h-4 w-4" />}
        action={(
          <>
            <a className={btnClass('outline')} href={`/reports/export/ar-aging?${q}`}><Download className="h-4 w-4" /> Export Aging Piutang (CSV)</a>
            <a className={btnClass('outline')} href={`/reports/export/ap-aging?${q}`}><Download className="h-4 w-4" /> Export Aging Hutang (CSV)</a>
          </>
        )}
      />
      <ReportFilters filters={filters} />

      <div className="grid gap-4 lg:grid-cols-2">
        <SectionCard title={`Aging Piutang (per ${filters?.to || '—'})`} bodyClassName="p-0">
          {(arAging || []).length === 0 ? (
            <Empty title="Tidak ada piutang beredar" description="Semua invoice pelanggan sudah lunas atau belum jatuh tempo." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[560px]">
                <Thead><tr><Th>Invoice</Th><Th>Pelanggan</Th><Th>Bucket</Th><Th className="text-right">Hari</Th><Th className="text-right">Sisa</Th></tr></Thead>
                <Tbody>
                  {arAging.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td className="font-medium text-slate-800">{r.invoice.document_number}</Td>
                      <Td>{r.invoice.customer_name}</Td>
                      <Td><span className="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{r.bucket}</span></Td>
                      <Td className="text-right tabular-nums">{r.days_overdue}</Td>
                      <Td className="text-right font-medium tabular-nums">Rp {fmtIDR(r.invoice.outstanding)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title={`Aging Hutang (per ${filters?.to || '—'})`} bodyClassName="p-0">
          {(apAging || []).length === 0 ? (
            <Empty title="Tidak ada hutang beredar" description="Semua pembelian sudah lunas atau belum jatuh tempo." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[560px]">
                <Thead><tr><Th>Pembelian</Th><Th>Supplier</Th><Th>Bucket</Th><Th className="text-right">Hari</Th><Th className="text-right">Sisa</Th></tr></Thead>
                <Tbody>
                  {apAging.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td className="font-medium text-slate-800">{r.purchase.document_number}</Td>
                      <Td>{r.purchase.supplier_name}</Td>
                      <Td><span className="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{r.bucket}</span></Td>
                      <Td className="text-right tabular-nums">{r.days_overdue}</Td>
                      <Td className="text-right font-medium tabular-nums">Rp {fmtIDR(r.outstanding ?? r.purchase.report_outstanding)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <Ledger title="Mutasi Buku Besar Piutang" ledger={arLedger} />
        <Ledger title="Mutasi Buku Besar Hutang" ledger={apLedger} />

        <SectionCard title="Pembayaran Piutang (periode)" bodyClassName="p-0">
          {(arPayments || []).length === 0 ? (
            <Empty title="Tidak ada pembayaran piutang" className="py-7" />
          ) : (
            <ul className="divide-y divide-slate-100 text-sm">
              {arPayments.map((p: any) => (
                <li key={p.id} className="flex items-center justify-between gap-2 px-4 py-2.5">
                  <span className="font-medium text-slate-700">{p.document_number}</span>
                  <span className="tabular-nums">Rp {fmtIDR(p.amount)}</span>
                </li>
              ))}
            </ul>
          )}
        </SectionCard>

        <SectionCard title="Pembayaran Hutang (periode)" bodyClassName="p-0">
          {(apPayments || []).length === 0 ? (
            <Empty title="Tidak ada pembayaran hutang" className="py-7" />
          ) : (
            <ul className="divide-y divide-slate-100 text-sm">
              {apPayments.map((p: any) => (
                <li key={p.id} className="flex items-center justify-between gap-2 px-4 py-2.5">
                  <span className="font-medium text-slate-700">{p.document_number}</span>
                  <span className="tabular-nums">Rp {fmtIDR(p.amount)}</span>
                </li>
              ))}
            </ul>
          )}
        </SectionCard>
      </div>
    </div>
  );
}
