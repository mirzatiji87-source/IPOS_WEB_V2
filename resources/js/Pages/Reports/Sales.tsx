import { Head } from '@inertiajs/react';
import { BarChart3, Download } from 'lucide-react';
import {
  Badge, Card, Empty, PageHeader, SectionCard, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { ReportFilters, buildQuery } from '../../Components/ReportFilters';
import { fmtIDR, fmtNum } from '../../lib/utils';

export default function SalesReport({ orders, invoices, returns, perItem, perCustomer, perSupplier, commission, cardPayments, cardSalesPayments, filters }: any) {
  const cardTotal = [...(cardPayments || []), ...(cardSalesPayments || [])].reduce((s: number, p: any) => s + parseFloat(p.amount || 0), 0);
  const cardCount = (cardPayments || []).length + (cardSalesPayments || []).length;
  const q = buildQuery(filters);
  const summaries = [
    { label: 'Pesanan Jual (SO)', value: orders?.total ?? orders?.data?.length ?? 0, tone: 'slate' },
    { label: 'Invoice Terposting', value: invoices?.total ?? invoices?.data?.length ?? 0, tone: 'indigo' },
    { label: 'Retur Penjualan', value: returns?.total ?? returns?.data?.length ?? 0, tone: 'amber' },
    { label: 'Total Pembayaran Kartu', value: `Rp ${fmtIDR(cardTotal)}`, tone: 'green' },
  ];

  return (
    <div className="space-y-5">
      <Head title="Laporan Penjualan — iPOS Web V2" />
      <PageHeader
        title="Laporan Penjualan"
        subtitle={`Ringkasan penjualan, retur, komisi, dan pembayaran kartu periode ${filters?.from || '—'} s.d. ${filters?.to || '—'}.`}
        icon={<BarChart3 className="h-4 w-4" />}
        action={(
          <>
            <a className={btnClass('outline')} href={`/reports/export/sales-per-customer?${q}`}><Download className="h-4 w-4" /> Export per Pelanggan (CSV)</a>
            <a className={btnClass('outline')} href={`/reports/export/sales-per-item?${q}`}><Download className="h-4 w-4" /> Export per Item (CSV)</a>
          </>
        )}
      />
      <ReportFilters filters={filters} />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {summaries.map((s) => (
          <Card key={s.label} className="p-4">
            <p className="text-xs font-medium text-slate-500">{s.label}</p>
            <p className="mt-1 text-lg font-semibold tabular-nums text-slate-800">{s.value}</p>
          </Card>
        ))}
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <SectionCard title="Penjualan per Pelanggan" bodyClassName="p-0">
          {(perCustomer || []).length === 0 ? (
            <Empty title="Tidak ada penjualan pada periode" description="Ubah rentang tanggal untuk melihat data lain." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[560px]">
                <Thead><tr><Th>Pelanggan</Th><Th className="text-right">Penjualan</Th><Th className="text-right">Retur</Th><Th className="text-right">Netto</Th></tr></Thead>
                <Tbody>
                  {perCustomer.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td className="font-medium text-slate-800">{r.customer_name || '(Tanpa pelanggan)'}</Td>
                      <Td className="text-right tabular-nums">Rp {fmtIDR(r.sales_total)}</Td>
                      <Td className="text-right tabular-nums text-amber-700">Rp {fmtIDR(r.returns_total)}</Td>
                      <Td className="text-right font-medium tabular-nums text-slate-800">Rp {fmtIDR(r.net_sales)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title="Penjualan per Item" bodyClassName="p-0">
          {(perItem || []).length === 0 ? (
            <Empty title="Belum ada item terjual" description="Tidak ada penjualan item pada periode ini." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[560px]">
                <Thead><tr><Th>Item</Th><Th className="text-right">Qty</Th><Th className="text-right">Total</Th><Th className="text-right">HPP</Th></tr></Thead>
                <Tbody>
                  {perItem.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td><span className="font-mono text-xs text-slate-500">{r.item_code}</span> — <span className="font-medium text-slate-800">{r.item_name}</span></Td>
                      <Td className="text-right tabular-nums">{fmtNum(r.qty)}</Td>
                      <Td className="text-right font-medium tabular-nums">Rp {fmtIDR(r.total)}</Td>
                      <Td className="text-right tabular-nums text-slate-600">Rp {fmtIDR(r.cogs)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title="Pembelian per Supplier (periode laporan)" subtitle="Angka ini adalah PEMBELIAN per supplier pada periode, bukan penjualan per supplier." bodyClassName="p-0">
          {(perSupplier || []).length === 0 ? (
            <Empty title="Tidak ada pembelian pada periode" className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[420px]">
                <Thead><tr><Th>Supplier</Th><Th className="text-right">Total Pembelian</Th></tr></Thead>
                <Tbody>
                  {perSupplier.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td className="font-medium text-slate-800">{r.supplier_name}</Td>
                      <Td className="text-right tabular-nums">Rp {fmtIDR(r.total)}</Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title="Komisi Sales" bodyClassName="p-0">
          {(commission || []).length === 0 ? (
            <Empty title="Belum ada data komisi" description="Komisi muncul dari invoice terposting dengan salesperson." className="py-8" />
          ) : (
            <TableWrap>
              <Table className="min-w-[420px]">
                <Thead><tr><Th>Salesperson</Th><Th className="text-right">Transaksi</Th><Th className="text-right">Komisi</Th></tr></Thead>
                <Tbody>
                  {commission.map((r: any, i: number) => (
                    <Tr key={i}>
                      <Td className="font-medium text-slate-800">{r.salesperson?.name || '—'}</Td>
                      <Td className="text-right tabular-nums">{r.count}</Td>
                      <Td className="text-right tabular-nums">
                        Rp {fmtIDR(r.commission_total)}
                        <span className="block text-[11px] text-slate-400">0 bila formula BLOCKED</span>
                      </Td>
                    </Tr>
                  ))}
                </Tbody>
              </Table>
            </TableWrap>
          )}
        </SectionCard>

        <SectionCard title="Pembayaran Kartu" className="lg:col-span-2">
          <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-slate-600">Total pembayaran kartu pada periode: <b className="tabular-nums text-slate-800">Rp {fmtIDR(cardTotal)}</b></p>
            <Badge tone="slate">{cardCount} pembayaran</Badge>
          </div>
        </SectionCard>
      </div>
    </div>
  );
}
