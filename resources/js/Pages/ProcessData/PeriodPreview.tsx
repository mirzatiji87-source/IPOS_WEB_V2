import { Head } from '@inertiajs/react';
import { ArrowLeft, Eye } from 'lucide-react';
import {
  Alert, Badge, Card, Empty, PageHeader, SectionCard, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

export default function PeriodPreview({ preview }: any) {
  const rows = preview?.rows || [];
  const totalDebit = rows.reduce((s: number, r: any) => s + (parseFloat(r.debit) || 0), 0);
  const totalCredit = rows.reduce((s: number, r: any) => s + (parseFloat(r.credit) || 0), 0);
  const balanced = Math.abs(totalDebit - totalCredit) < 0.005;

  return (
    <div className="space-y-5">
      <Head title={`Preview Periode ${preview?.year || ''}-${String(preview?.month || '').padStart(2, '0')} — iPOS Web V2`} />
      <PageHeader
        title={`Preview Periode ${preview?.year}-${String(preview?.month).padStart(2, '0')}`}
        subtitle={`${preview?.from || '—'} s.d. ${preview?.to || '—'} — belum dieksekusi.`}
        icon={<Eye className="h-4 w-4" />}
        action={<a href="/process-data/periods" className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Kembali ke Proses Data</a>}
      />
      <Alert tone="info" title="Preview bersifat read-only">
        Data di bawah adalah perkiraan jurnal periode. Belum ada jurnal atau perubahan data yang diposting.
      </Alert>

      <SectionCard
        title="Rencana Jurnal Periode"
        action={balanced ? <Badge tone="green">Seimbang</Badge> : <Badge tone="amber">Belum seimbang</Badge>}
        bodyClassName="p-0"
      >
        {rows.length === 0 ? (
          <Empty title="Tidak ada baris jurnal" description="Tidak ada transaksi yang perlu diproses pada periode ini." className="py-8" />
        ) : (
          <>
            <TableWrap>
              <Table className="min-w-[520px]">
                <Thead><tr><Th>Akun</Th><Th className="text-right">Debit</Th><Th className="text-right">Kredit</Th></tr></Thead>
                <Tbody>
                  {rows.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td><span className="font-mono text-xs text-slate-500">{r.account_code}</span> — <span className="font-medium text-slate-800">{r.account_name}</span></Td>
                      <Td className="text-right tabular-nums">{Number(r.debit) !== 0 ? fmtIDR(r.debit) : '—'}</Td>
                      <Td className="text-right tabular-nums">{Number(r.credit) !== 0 ? fmtIDR(r.credit) : '—'}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
            <div className="flex flex-wrap items-center justify-end gap-4 border-t border-slate-100 bg-slate-50/60 px-4 py-3 text-sm">
              <span className="text-slate-500">Total Debit <b className="ml-1 tabular-nums text-slate-800">Rp {fmtIDR(totalDebit)}</b></span>
              <span className="text-slate-500">Total Kredit <b className="ml-1 tabular-nums text-slate-800">Rp {fmtIDR(totalCredit)}</b></span>
            </div>
          </>
        )}
      </SectionCard>
    </div>
  );
}
