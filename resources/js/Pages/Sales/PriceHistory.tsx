import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, TrendingUp } from 'lucide-react';
import {
  Btn, Card, Empty, PageHeader, Pagination, Select, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR } from '../../lib/utils';

export default function PriceHistory({ history, items, filters }: any) {
  const data = history?.data ?? [];
  return (
    <div className="space-y-5">
      <Head title="History Harga Jual — iPOS Web V2" />
      <PageHeader
        title="History Harga Jual"
        subtitle="Riwayat harga jual per item dari transaksi penjualan yang sudah diposting."
        icon={<TrendingUp className="h-4 w-4" />}
      />

      <Card className="p-4">
        <form method="get" action="/sales/price-history" className="flex flex-col gap-2.5 sm:flex-row sm:items-end">
          <Select label="Filter Item" name="item_id" defaultValue={filters?.item_id || ''} containerClassName="sm:w-80">
            <option value="">Semua Item</option>
            {(items || []).map((i: any) => <option key={i.id} value={i.id}>{i.code} — {i.name}</option>)}
          </Select>
          <div className="flex gap-2">
            <Btn type="submit" variant="dark">Terapkan Filter</Btn>
            {filters?.item_id && <Link href="/sales/price-history" className={btnClass('outline')}>Reset</Link>}
          </div>
        </form>
      </Card>

      <Card>
        <TableWrap>
          <Table className="min-w-[760px]">
            <Thead>
              <tr>
                <Th>Tanggal</Th>
                <Th>Pelanggan</Th>
                <Th>Item</Th>
                <Th className="text-right">Harga Jual</Th>
                <Th>Dokumen</Th>
              </tr>
            </Thead>
            <Tbody>
              {data.length === 0 && (
                <tr>
                  <td colSpan={5}>
                    <Empty title="Belum ada riwayat harga" description="Riwayat akan muncul setelah ada transaksi penjualan untuk item terpilih." />
                  </td>
                </tr>
              )}
              {data.map((r: any) => (
                <Tr key={r.id}>
                  <Td className="whitespace-nowrap text-slate-500">{String(r.sales_invoice?.transaction_date || '').slice(0, 10) || '—'}</Td>
                  <Td>{r.sales_invoice?.customer_name || 'Umum'}</Td>
                  <Td className="font-medium text-slate-800">{r.item_name || '—'}</Td>
                  <Td className="whitespace-nowrap text-right font-medium tabular-nums">Rp {fmtIDR(r.unit_price)}</Td>
                  <Td>
                    {r.sales_invoice?.document_number ? (
                      <span className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600">{r.sales_invoice.document_number}<ArrowUpRight className="h-3 w-3" /></span>
                    ) : '—'}
                  </Td>
                </Tr>
              ))}
            </Tbody>
          </Table>
        </TableWrap>
        <Pagination meta={history?.meta} />
      </Card>
    </div>
  );
}
