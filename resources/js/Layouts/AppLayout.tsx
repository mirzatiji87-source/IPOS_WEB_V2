import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState, type ReactNode } from 'react';
import {
  BarChart3, BookOpen, Boxes, ChevronDown, ChevronRight, ClipboardList, Cog, Database, FileText, Home,
  LogOut, Menu, Package, Printer, ReceiptText, RefreshCcw, Scale, Search, ShoppingCart, Store, Wallet, X,
} from 'lucide-react';
import type { PageProps } from '../types';
import { ConfirmProvider, Flash, Spinner, cn } from '../Components/ui';

const NAV: { group: string; items: { label: string; href: string; icon: any; perm?: string }[] }[] = [
  {
    group: 'Master Data',
    items: [
      { label: 'Item', href: '/master/items', icon: Package, perm: 'master.view' },
      { label: 'Brand', href: '/master/brands', icon: FileText, perm: 'master.view' },
      { label: 'Kategori', href: '/master/categories', icon: FileText, perm: 'master.view' },
      { label: 'Satuan', href: '/master/units', icon: Scale, perm: 'master.view' },
      { label: 'Gudang', href: '/master/warehouses', icon: Store, perm: 'master.view' },
      { label: 'Bank', href: '/master/banks', icon: Wallet, perm: 'master.view' },
      { label: 'Supplier', href: '/master/suppliers', icon: ShoppingCart, perm: 'master.view' },
      { label: 'Pelanggan', href: '/master/customers', icon: ReceiptText, perm: 'master.view' },
      { label: 'Grup Pelanggan', href: '/master/customer-groups', icon: ReceiptText, perm: 'master.view' },
      { label: 'Sales', href: '/master/salespeople', icon: ReceiptText, perm: 'master.view' },
      { label: 'Pengaturan Point', href: '/master/points', icon: Cog, perm: 'settings.manage' },
    ],
  },
  {
    group: 'Pembelian',
    items: [
      { label: 'Pesanan (PO)', href: '/purchases/orders', icon: ClipboardList, perm: 'purchases.view' },
      { label: 'Pembelian', href: '/purchases/invoices', icon: ShoppingCart, perm: 'purchases.view' },
      { label: 'Pembayaran Hutang', href: '/purchases/supplier-payments', icon: Wallet, perm: 'purchases.view' },
      { label: 'Retur Pembelian', href: '/purchases/returns', icon: RefreshCcw, perm: 'purchases.view' },
      { label: 'History Harga Beli', href: '/purchases/price-history', icon: BarChart3, perm: 'purchases.view' },
    ],
  },
  {
    group: 'Penjualan',
    items: [
      { label: 'Pesanan Jual (SO)', href: '/sales/orders', icon: ClipboardList, perm: 'sales.view' },
      { label: 'DP Penjualan', href: '/sales/order-payments', icon: Wallet, perm: 'sales.view' },
      { label: 'Kasir POS', href: '/sales/pos', icon: Printer, perm: 'sales.pos' },
      { label: 'Penjualan', href: '/sales/invoices', icon: ReceiptText, perm: 'sales.view' },
      { label: 'Pembayaran Piutang', href: '/sales/payments', icon: Wallet, perm: 'sales.view' },
      { label: 'Retur Jual', href: '/sales/returns', icon: RefreshCcw, perm: 'sales.view' },
      { label: 'History Harga Jual', href: '/sales/price-history', icon: BarChart3, perm: 'sales.view' },
    ],
  },
  {
    group: 'Persediaan',
    items: [
      { label: 'Saldo Stok', href: '/inventory/balances', icon: Boxes, perm: 'inventory.view' },
      { label: 'Kartu Stok', href: '/inventory/stock-card', icon: FileText, perm: 'inventory.view' },
      { label: 'Item Masuk', href: '/inventory/stock-ins', icon: Package, perm: 'inventory.view' },
      { label: 'Item Keluar', href: '/inventory/stock-outs', icon: Package, perm: 'inventory.view' },
      { label: 'Transfer Gudang', href: '/inventory/transfers', icon: RefreshCcw, perm: 'inventory.view' },
      { label: 'Opname', href: '/inventory/opnames', icon: ClipboardList, perm: 'inventory.view' },
      { label: 'Serial', href: '/inventory/serials', icon: FileText, perm: 'inventory.view' },
      { label: 'Mutasi', href: '/inventory/movements', icon: FileText, perm: 'inventory.view' },
    ],
  },
  {
    group: 'Akuntansi',
    items: [
      { label: 'Chart of Accounts', href: '/accounting/accounts', icon: BookOpen, perm: 'accounting.view' },
      { label: 'Account Mapping', href: '/accounting/mappings', icon: Cog, perm: 'accounting.view' },
      { label: 'Jurnal', href: '/accounting/journals', icon: BookOpen, perm: 'accounting.view' },
      { label: 'Kas Masuk/Keluar', href: '/accounting/cash', icon: Wallet, perm: 'accounting.view' },
      { label: 'Saldo Awal', href: '/accounting/openings', icon: Scale, perm: 'accounting.view' },
    ],
  },
  {
    group: 'Proses Data',
    items: [
      { label: 'Periode', href: '/process-data/periods', icon: Database, perm: 'accounting.view' },
      { label: 'Preview Periode', href: '/process-data/preview?year=' + new Date().getFullYear() + '&month=' + (new Date().getMonth() + 1), icon: FileText, perm: 'accounting.view' },
    ],
  },
  {
    group: 'Laporan',
    items: [
      { label: 'Master Data', href: '/reports/master', icon: BarChart3, perm: 'reports.view' },
      { label: 'Pembelian', href: '/reports/purchasing', icon: BarChart3, perm: 'reports.view' },
      { label: 'Penjualan', href: '/reports/sales', icon: BarChart3, perm: 'reports.view' },
      { label: 'Hutang Piutang', href: '/reports/receivables', icon: BarChart3, perm: 'reports.view' },
      { label: 'Persediaan', href: '/reports/inventory', icon: BarChart3, perm: 'reports.view' },
      { label: 'Akuntansi', href: '/reports/accounting', icon: BarChart3, perm: 'reports.view' },
    ],
  },
  {
    group: 'Pengaturan',
    items: [
      { label: 'Umum & User', href: '/settings', icon: Cog, perm: 'settings.manage' },
      { label: 'Import Excel', href: '/settings/import', icon: FileText, perm: 'settings.manage' },
    ],
  },
];

function isActiveHref(href: string, url: string) {
  const target = href.split('?')[0];
  const path = url.split('?')[0];
  if (target === '/' || target === '/dashboard') return path === '/' || path === '/dashboard';
  if (target === '/settings') return path === '/settings';
  if (target === '/accounting/accounts') return path === target || path.startsWith(target + '/');
  return path === target || path.startsWith(target + '/');
}

function Sidebar({
  url, activeGroup, user, companyName, onNavigate, onLogout, loggingOut, onClose,
}: {
  url: string;
  activeGroup?: string;
  user?: { name?: string; email?: string; roles?: string[]; permissions?: string[] } | null;
  companyName?: string;
  onNavigate?: () => void;
  onLogout: () => void;
  loggingOut: boolean;
  onClose?: () => void;
}) {
  const [query, setQuery] = useState('');
  const [expanded, setExpanded] = useState<Set<string>>(() => new Set(activeGroup ? [activeGroup] : []));

  const userPerms = useMemo(() => user?.permissions || [], [user]);
  const hasPerm = (perm?: string) => !perm || userPerms.includes(perm) || userPerms.includes('*');
  const showDashboard = hasPerm('reports.view') || hasPerm('accounting.view');
  const homeHref = showDashboard ? '/dashboard' : (hasPerm('sales.pos') ? '/sales/pos' : '/dashboard');

  useEffect(() => {
    if (!activeGroup) return;
    setExpanded((prev) => {
      if (prev.has(activeGroup)) return prev;
      const next = new Set(prev);
      next.add(activeGroup);
      return next;
    });
  }, [activeGroup]);

  const q = query.trim().toLowerCase();
  const sections = useMemo(() => {
    const allowed = NAV.map((s) => ({
      ...s,
      items: s.items.filter((it) => hasPerm(it.perm)),
    })).filter((s) => s.items.length > 0);
    if (!q) return allowed;
    return allowed.map((s) => ({
      ...s,
      items: s.items.filter((it) => it.label.toLowerCase().includes(q) || s.group.toLowerCase().includes(q)),
    })).filter((s) => s.items.length > 0);
  }, [q, userPerms]);

  const toggle = (group: string) => {
    setExpanded((prev) => {
      const next = new Set(prev);
      if (next.has(group)) next.delete(group);
      else next.add(group);
      return next;
    });
  };

  const roleLabel = user?.roles?.[0] || (user ? 'Pengguna' : '');

  return (
    <nav className="flex h-full flex-col bg-slate-900 text-slate-300" aria-label="Navigasi utama">
      <div className="flex items-center justify-between gap-2 border-b border-white/10 px-4 py-4">
        <Link href={homeHref} className="flex min-w-0 items-center gap-2.5" onClick={onNavigate}>
          <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm">
            <Store className="h-5 w-5" />
          </span>
          <span className="min-w-0">
            <span className="block text-sm font-bold tracking-tight text-white">iPOS Web V2</span>
            <span className="block max-w-[170px] truncate text-[11px] text-slate-400">{companyName || 'Sistem Kasir & ERP'}</span>
          </span>
        </Link>
        {onClose && (
          <button type="button" onClick={onClose} className="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white" aria-label="Tutup menu">
            <X className="h-5 w-5" />
          </button>
        )}
      </div>

      <div className="px-3 pb-2 pt-3">
        <div className="relative">
          <Search className="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
          <input
            type="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Cari menu..."
            aria-label="Cari menu"
            className="w-full rounded-lg border border-white/10 bg-slate-800/80 py-1.5 pl-8 pr-2.5 text-xs text-slate-200 outline-none transition placeholder:text-slate-500 focus:border-indigo-500/70 focus:ring-2 focus:ring-indigo-500/20"
          />
        </div>
      </div>

      <div className="scrollbar-thin flex-1 overflow-y-auto px-3 pb-4">
        {!q && showDashboard && (
          <Link
            href="/dashboard"
            onClick={onNavigate}
            className={cn(
              'mb-3 flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition',
              isActiveHref('/dashboard', url) ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white',
            )}
          >
            <Home className="h-4 w-4 shrink-0" />
            Dashboard
          </Link>
        )}

        <div className="space-y-1">
          {sections.map((section) => {
            const isOpen = !!q || expanded.has(section.group);
            const groupActive = section.group === activeGroup;
            return (
              <div key={section.group}>
                {q ? (
                  <div className="px-2 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500">{section.group}</div>
                ) : (
                  <button
                    type="button"
                    onClick={() => toggle(section.group)}
                    aria-expanded={isOpen}
                    className={cn(
                      'flex w-full items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-left text-[11px] font-semibold uppercase tracking-wider transition',
                      groupActive ? 'text-indigo-300' : 'text-slate-400 hover:bg-white/5 hover:text-slate-200',
                    )}
                  >
                    <span className="truncate">{section.group}</span>
                    <ChevronDown className={cn('h-3.5 w-3.5 shrink-0 transition-transform', isOpen ? 'rotate-0' : '-rotate-90')} aria-hidden="true" />
                  </button>
                )}
                {isOpen && (
                  <div className="mt-0.5 space-y-0.5 pl-1">
                    {section.items.map((item) => {
                      const active = isActiveHref(item.href, url);
                      const Icon = item.icon;
                      return (
                        <Link
                          key={item.href}
                          href={item.href}
                          onClick={onNavigate}
                          aria-current={active ? 'page' : undefined}
                          className={cn(
                            'flex items-center gap-2.5 rounded-lg px-3 py-1.5 text-[13px] transition',
                            active
                              ? 'bg-indigo-600 font-medium text-white shadow-sm'
                              : 'text-slate-300 hover:bg-white/10 hover:text-white',
                          )}
                        >
                          <Icon className={cn('h-4 w-4 shrink-0', active ? 'text-white' : 'text-slate-400')} aria-hidden="true" />
                          <span className="truncate">{item.label}</span>
                        </Link>
                      );
                    })}
                  </div>
                )}
              </div>
            );
          })}
          {q && sections.length === 0 && (
            <p className="px-3 py-6 text-center text-xs text-slate-500">Menu tidak ditemukan.</p>
          )}
        </div>
      </div>

      <div className="border-t border-white/10 p-3">
        <div className="mb-2 flex items-center gap-2.5 rounded-lg bg-white/5 px-3 py-2">
          <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-500/20 text-xs font-bold uppercase text-indigo-300">
            {(user?.name || 'U').slice(0, 2)}
          </span>
          <span className="min-w-0 flex-1">
            <span className="block truncate text-xs font-semibold text-white">{user?.name || 'Pengguna'}</span>
            <span className="block truncate text-[10px] text-slate-400">{roleLabel}</span>
          </span>
        </div>
        <button
          type="button"
          onClick={onLogout}
          disabled={loggingOut}
          className="flex w-full items-center justify-center gap-2 rounded-lg border border-white/10 bg-slate-800/80 px-3 py-2 text-xs font-medium text-slate-200 transition hover:bg-slate-700 disabled:opacity-60"
        >
          {loggingOut ? <Spinner className="h-3.5 w-3.5 text-slate-200" /> : <LogOut className="h-3.5 w-3.5" aria-hidden="true" />}
          {loggingOut ? 'Keluar...' : 'Keluar'}
        </button>
      </div>
    </nav>
  );
}

export default function AppLayout({ children }: { children: ReactNode }) {
  const page = usePage<PageProps>();
  const user = page.props.auth?.user;
  const companyName = (page.props as any).company?.name;
  const [open, setOpen] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const url = page.url;
  const path = url.split('?')[0];

  const activeGroup = useMemo(() => NAV.find((s) => s.items.some((it) => isActiveHref(it.href, url)))?.group, [url]);
  const activeItem = useMemo(() => NAV.flatMap((s) => s.items).find((it) => isActiveHref(it.href, url)), [url]);
  const isDashboard = path === '/' || path === '/dashboard';

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') setOpen(false); };
    document.addEventListener('keydown', onKey);
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = prev;
    };
  }, [open]);

  const handleLogout = () => {
    setLoggingOut(true);
    router.post('/logout', {}, { onFinish: () => setLoggingOut(false) });
  };

  return (
    <ConfirmProvider>
      <div className="min-h-screen bg-slate-50 text-slate-800">
        <aside className="fixed inset-y-0 left-0 z-40 hidden w-72 lg:block">
          <Sidebar
            url={url}
            activeGroup={activeGroup}
            user={user}
            companyName={companyName}
            onLogout={handleLogout}
            loggingOut={loggingOut}
          />
        </aside>

        {open && (
          <div className="fixed inset-0 z-50 lg:hidden" role="presentation">
            <div className="absolute inset-0 bg-slate-900/60 backdrop-blur-[1px]" onClick={() => setOpen(false)} aria-hidden="true" />
            <div className="absolute inset-y-0 left-0 w-80 max-w-[86vw] shadow-2xl">
              <Sidebar
                url={url}
                activeGroup={activeGroup}
                user={user}
                companyName={companyName}
                onNavigate={() => setOpen(false)}
                onClose={() => setOpen(false)}
                onLogout={handleLogout}
                loggingOut={loggingOut}
              />
            </div>
          </div>
        )}

        <div className="flex min-h-screen flex-col lg:pl-72">
          <header className="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div className="flex h-14 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
              <div className="flex min-w-0 items-center gap-2.5">
                <button
                  type="button"
                  onClick={() => setOpen(true)}
                  className="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 lg:hidden"
                  aria-label="Buka menu navigasi"
                  aria-expanded={open}
                >
                  <Menu className="h-5 w-5" />
                </button>
                <div className="flex min-w-0 items-center gap-1.5 text-sm lg:hidden">
                  <span className="truncate font-semibold text-slate-800">{isDashboard ? 'Dashboard' : activeItem?.label || 'iPOS Web V2'}</span>
                </div>
                <nav className="hidden min-w-0 items-center gap-1.5 text-sm lg:flex" aria-label="Lokasi halaman">
                  <span className="text-slate-400">iPOS Web V2</span>
                  <ChevronRight className="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true" />
                  {isDashboard ? (
                    <span className="font-medium text-slate-700">Dashboard</span>
                  ) : (
                    <>
                      {activeGroup && (
                        <>
                          <span className="text-slate-500">{activeGroup}</span>
                          <ChevronRight className="h-3.5 w-3.5 shrink-0 text-slate-300" aria-hidden="true" />
                        </>
                      )}
                      <span className="truncate font-medium text-slate-800">{activeItem?.label || 'Halaman'}</span>
                    </>
                  )}
                </nav>
              </div>

              <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                <div className="hidden items-center gap-2 sm:flex">
                  <span className="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-50 text-xs font-bold uppercase text-indigo-600 ring-1 ring-indigo-100">
                    {(user?.name || 'U').slice(0, 2)}
                  </span>
                  <div className="leading-tight">
                    <div className="max-w-[140px] truncate text-xs font-semibold text-slate-700">{user?.name || 'Pengguna'}</div>
                    <div className="max-w-[140px] truncate text-[10px] capitalize text-slate-400">{user?.roles?.[0] || 'Pengguna'}</div>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={handleLogout}
                  disabled={loggingOut}
                  className="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 disabled:opacity-60"
                  title="Keluar"
                  aria-label="Keluar dari akun"
                >
                  {loggingOut ? <Spinner className="h-3.5 w-3.5" /> : <LogOut className="h-4 w-4" aria-hidden="true" />}
                  <span className="hidden sm:inline">Keluar</span>
                </button>
              </div>
            </div>
          </header>

          <main className="mx-auto w-full max-w-[1500px] flex-1 p-4 sm:p-6 lg:p-8">
            <Flash />
            {children}
          </main>
        </div>
      </div>
    </ConfirmProvider>
  );
}
