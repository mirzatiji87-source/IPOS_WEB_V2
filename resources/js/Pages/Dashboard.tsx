import { Head, Link, usePage } from '@inertiajs/react';
import {
  AlertTriangle, ArrowUpRight, CalendarDays, Package, ReceiptText, ShoppingCart, TrendingUp, Wallet, WalletCards,
} from 'lucide-react';
import { Badge, Card, Empty, Input, PageHeader, SectionCard, StatusBadge, btnClass } from '../Components/ui';
import { fmtIDR } from '../lib/utils';
import type { PageProps } from '../types';

export default function Dashboard({ stats, recentSales, recentPurchases, can }: any) {
  const page = usePage<PageProps>();
  const perms = page.props.auth?.user?.permissions || [];
  const canFinance = !!can?.finance;
  const canLowStock = !!can?.low_stock;
  const cards = [
    ...(canFinance ? [
      { label: 'Penjualan (periode)', value: 'Rp ' + fmtIDR(stats?.sales), icon: ReceiptText, tone: 'bg-indigo-50 text-indigo-600', note: 'Total invoice penjualan posted' },
      { label: 'HPP (periode)', value: 'Rp ' + fmtIDR(stats?.cogs), icon: Package, tone: 'bg-amber-50 text-amber-600', note: 'Harga pokok penjualan periode' },
      { label: 'Pembelian (periode)', value: 'Rp ' + fmtIDR(stats?.purchases), icon: ShoppingCart, tone: 'bg-blue-50 text-blue-600', note: 'Total pembelian posted' },
      { label: 'Piutang Beredar', value: 'Rp ' + fmtIDR(stats?.ar_outstanding), icon: Wallet, tone: 'bg-emerald-50 text-emerald-600', note: 'Outstanding invoice pelanggan' },
      { label: 'Hutang Beredar', value: 'Rp ' + fmtIDR(stats?.ap_outstanding), icon: WalletCards, tone: 'bg-rose-50 text-rose-600', note: 'Outstanding pembelian supplier' },
    ] : []),
    ...(canLowStock ? [
      { label: 'Item Stok Minimum', value: String(stats?.low_stock_count ?? 0), icon: AlertTriangle, tone: 'bg-orange-50 text-orange-600', note: 'Item INV aktif mencapai min. stok' },
    ] : []),
  ];

  const periodLabel = stats?.from && stats?.to ? `${stats.from} s.d. ${stats.to}` : '';

  return (
    <div className="space-y-5">
      <Head title="Dashboard — iPOS Web V2" />
      <PageHeader
        title="Dashboard"
        subtitle="Ringkasan operasional dari ledger nyata — bukan angka dummy."
        action={(
          <>
            {perms.includes('sales.pos') && (
              <Link href="/sales/pos" className={btnClass('primary')}>
                <ShoppingCart className="h-4 w-4" /> Buka Kasir POS
              </Link>
            )}
            {perms.includes('sales.view') && (
              <Link href="/sales/invoices" className={btnClass('outline')}>
                Lihat Penjualan <ArrowUpRight className="h-4 w-4" />
              </Link>
            )}
          </>
        )}
      />

      {canFinance && (
        <Card className="p-4">
          <form method="get" action="/dashboard" className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
            <div className="flex items-center gap-2 text-xs font-medium text-slate-500 sm:pb-2.5">
              <CalendarDays className="h-4 w-4 text-slate-400" aria-hidden="true" />
              Periode laporan
            </div>
            <div className="grid flex-1 grid-cols-1 gap-2 sm:grid-cols-[auto_auto_auto] sm:items-end">
              <Input label="Dari tanggal" type="date" name="from" defaultValue={stats?.from} containerClassName="sm:w-44" />
              <Input label="Sampai tanggal" type="date" name="to" defaultValue={stats?.to} containerClassName="sm:w-44" />
              <div className="flex gap-2">
                <button type="submit" className={btnClass('dark', 'md', 'w-full sm:w-auto')}>Terapkan</button>
                <Link href="/dashboard" className={btnClass('outline')}>Reset</Link>
              </div>
            </div>
            {periodLabel && <span className="text-xs text-slate-400 sm:ml-auto sm:pb-2.5">Menampilkan periode {periodLabel}</span>}
          </form>
        </Card>
      )}

      {!canFinance && (
        <Card className="p-4 text-sm text-slate-600">
          Anda tidak memiliki izin laporan atau akuntansi. Dashboard ini hanya menampilkan ringkasan operasional yang diizinkan untuk role Anda.
        </Card>
      )}

      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        {cards.map((c) => {
          const Icon = c.icon;
          return (
            <Card key={c.label} className="p-4 transition-shadow hover:shadow-md sm:p-5">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <div className="text-xs font-medium uppercase tracking-wide text-slate-500">{c.label}</div>
                  <div className="mt-1.5 truncate text-lg font-bold tabular-nums tracking-tight text-slate-900 sm:text-xl" title={c.value}>{c.value}</div>
                  <div className="mt-1 text-[11px] text-slate-400">{c.note}</div>
                </div>
                <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-lg ${c.tone}`}>
                  <Icon className="h-5 w-5" aria-hidden="true" />
                </span>
              </div>
            </Card>
          );
        })}
      </div>

      {canFinance && (
      <div className="grid gap-4 xl:grid-cols-2">
        <SectionCard
          title="Penjualan Terakhir"
          subtitle="10 invoice posted terbaru"
          action={<Link href="/sales/invoices" className="text-xs font-medium text-indigo-600 hover:text-indigo-800 hover:underline">Lihat semua</Link>}
          bodyClassName="p-0"
        >
          {(!recentSales || recentSales.length === 0) ? (
            <Empty title="Belum ada penjualan" description="Transaksi penjualan yang diposting akan tampil di sini." />
          ) : (
            <ul className="divide-y divide-slate-100">
              {(recentSales || []).map((s: any) => (
                <li key={s.id}>
                  <Link href={`/sales/invoices/${s.id}`} className="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-slate-50/80 sm:px-5">
                    <div className="flex min-w-0 items-center gap-3">
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                        <TrendingUp className="h-4 w-4" aria-hidden="true" />
                      </span>
                      <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-1.5">
                          <span className="truncate text-sm font-medium text-slate-800">{s.document_number}</span>
                          <Badge tone={s.channel === 'pos' ? 'indigo' : 'slate'}>{s.channel === 'pos' ? 'POS' : 'Backoffice'}</Badge>
                        </div>
                        <div className="truncate text-xs text-slate-400">{s.customer?.name || s.customer_name || 'Pelanggan umum'}</div>
                      </div>
                    </div>
                    <span className="shrink-0 text-sm font-semibold tabular-nums text-slate-800">Rp {fmtIDR(s.grand_total)}</span>
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </SectionCard>

        <SectionCard
          title="Pembelian Terakhir"
          subtitle="10 dokumen pembelian posted terbaru"
          action={<Link href="/purchases/invoices" className="text-xs font-medium text-indigo-600 hover:text-indigo-800 hover:underline">Lihat semua</Link>}
          bodyClassName="p-0"
        >
          {(!recentPurchases || recentPurchases.length === 0) ? (
            <Empty title="Belum ada pembelian" description="Dokumen pembelian yang diposting akan tampil di sini." />
          ) : (
            <ul className="divide-y divide-slate-100">
              {(recentPurchases || []).map((s: any) => (
                <li key={s.id}>
                  <Link href={`/purchases/invoices/${s.id}`} className="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-slate-50/80 sm:px-5">
                    <div className="flex min-w-0 items-center gap-3">
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                        <ShoppingCart className="h-4 w-4" aria-hidden="true" />
                      </span>
                      <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-1.5">
                          <span className="truncate text-sm font-medium text-slate-800">{s.document_number}</span>
                          <StatusBadge status={s.status} />
                        </div>
                        <div className="truncate text-xs text-slate-400">{s.supplier?.name || s.supplier_name || 'Supplier'}</div>
                      </div>
                    </div>
                    <span className="shrink-0 text-sm font-semibold tabular-nums text-slate-800">Rp {fmtIDR(s.grand_total)}</span>
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </SectionCard>
      </div>
      )}
    </div>
  );
}
