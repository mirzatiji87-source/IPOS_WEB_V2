import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Barcode, Boxes } from 'lucide-react';
import {
  Badge, Card, Empty, ItemPhoto, PageHeader, SectionCard, StatusBadge, Table, TableWrap, Tbody, Td, Th, Thead, Tr, btnClass,
} from '../../Components/ui';
import { fmtIDR, fmtNum } from '../../lib/utils';

export default function ItemDetail({ item }: any) {
  const umum = [
    { label: 'Tipe', value: <Badge tone={item.type === 'INV' ? 'blue' : item.type === 'SRV' ? 'violet' : 'slate'}>{item.type}</Badge> },
    { label: 'Barcode', value: item.barcode || '—' },
    { label: 'Brand', value: item.brand?.name || '—' },
    { label: 'Kategori', value: item.category?.name || '—' },
    { label: 'Satuan Dasar', value: item.base_unit?.name || item.baseUnit?.name || '—' },
    { label: 'Harga Jual', value: `Rp ${fmtIDR(item.sale_price)}` },
    { label: 'Harga Pokok Master', value: `Rp ${fmtIDR(item.cost_price)}` },
    { label: 'Stok Minimum', value: fmtNum(item.min_stock) },
    { label: 'Serial', value: item.is_serialized ? 'Ya' : 'Tidak' },
    { label: 'Bisa Point', value: item.earn_points ? 'Ya' : 'Tidak' },
    { label: 'Status', value: <StatusBadge status={item.is_active === false ? 'inactive' : 'active'}>{item.is_active === false ? 'Nonaktif' : 'Aktif'}</StatusBadge> },
  ];

  return (
    <div className="space-y-5">
      <Head title={`${item.code} — ${item.name} — iPOS Web V2`} />
      <PageHeader
        title={`${item.code} — ${item.name}`}
        subtitle="Detail master item, konversi satuan, harga bertingkat, dan diskon."
        breadcrumbs={[{ label: 'Master Data', href: '/master/items' }, { label: 'Item', href: '/master/items' }, { label: item.code }]}
        action={(
          <>
            <a href={`/master/items/${item.id}/barcode`} className={btnClass('primary')}><Barcode className="h-4 w-4" /> Cetak Barcode PDF</a>
            <Link href={`/inventory/stock-card?item_id=${item.id}`} className={btnClass('outline')}><Boxes className="h-4 w-4" /> Kartu Stok</Link>
            <Link href="/master/items" className={btnClass('outline')}><ArrowLeft className="h-4 w-4" /> Kembali</Link>
          </>
        )}
      />

      <div className="grid gap-4 lg:grid-cols-5">
        <Card className="p-4 sm:p-5 lg:col-span-3">
          <h2 className="mb-3 text-sm font-semibold text-slate-800">Informasi Umum</h2>
          <dl className="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
            {umum.map((row) => (
              <div key={row.label}>
                <dt className="text-xs text-slate-500">{row.label}</dt>
                <dd className="mt-1 font-medium text-slate-800">{row.value}</dd>
              </div>
            ))}
          </dl>
          <ItemPhoto
            path={item.image_path}
            alt={`Foto ${item.name}`}
            className="mt-4 h-40 max-w-full rounded-xl object-contain ring-1 ring-slate-200 sm:object-cover"
            iconClassName="h-8 w-8"
          />
          {item.datasheet && (
            <div className="mt-4 border-t border-slate-100 pt-4">
              <h3 className="mb-1.5 text-xs font-semibold text-slate-600">Datasheet</h3>
              <p className="whitespace-pre-wrap text-sm leading-relaxed text-slate-600">{item.datasheet}</p>
            </div>
          )}
        </Card>

        <div className="space-y-4 lg:col-span-2">
          <SectionCard title="Konversi Satuan" bodyClassName="p-0">
            {(item.conversions || []).length === 0 ? (
              <Empty title="Belum ada konversi" description="Item menggunakan satuan dasar secara langsung." className="py-7" />
            ) : (
              <ul className="divide-y divide-slate-100">
                {item.conversions.map((c: any) => (
                  <li key={c.id} className="px-4 py-2.5 text-sm text-slate-700">
                    1 {c.from_unit?.code || c.fromUnit?.code || '?'} = <b>{fmtNum(c.factor)}</b> {c.to_unit?.code || c.toUnit?.code || '?'}
                  </li>
                ))}
              </ul>
            )}
          </SectionCard>
          <SectionCard title="Harga Bertingkat" bodyClassName="p-0">
            {(item.prices || []).length === 0 ? (
              <Empty title="Memakai harga jual default" className="py-7" />
            ) : (
              <ul className="divide-y divide-slate-100">
                {item.prices.map((p: any) => (
                  <li key={p.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm">
                    <span className="text-slate-600">Min {fmtNum(p.min_qty || 0)}{p.level ? ` · Level ${p.level}` : ''}</span>
                    <span className="font-medium tabular-nums text-slate-800">Rp {fmtIDR(p.price)}</span>
                  </li>
                ))}
              </ul>
            )}
          </SectionCard>
        </div>
      </div>

      <SectionCard title="Diskon Bertingkat" bodyClassName="p-0">
        {(item.discount_tiers || []).length === 0 ? (
          <Empty title="Belum ada diskon bertingkat" className="py-8" />
        ) : (
          <TableWrap>
            <Table className="min-w-[480px]">
              <Thead>
                <tr><Th>Qty Minimum</Th><Th className="text-right">Diskon</Th><Th className="text-right">Urutan</Th></tr>
              </Thead>
              <Tbody>
                {item.discount_tiers.map((d: any) => (
                  <Tr key={d.id}>
                    <Td>{fmtNum(d.min_qty)}</Td>
                    <Td className="text-right font-medium">{fmtNum(d.discount_percent)}%</Td>
                    <Td className="text-right text-slate-500">{d.sequence}</Td>
                  </Tr>
                ))}
              </Tbody>
            </Table>
          </TableWrap>
        )}
      </SectionCard>
    </div>
  );
}
