import { usePage } from '@inertiajs/react';
import { CalendarDays, RotateCcw, Search } from 'lucide-react';
import { Btn, Card, Input, btnClass } from './ui';

export function buildQuery(filters: any = {}, extra: Record<string, any> = {}) {
  const params = new URLSearchParams();
  const all = { ...(filters || {}), ...(extra || {}) };
  Object.entries(all).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== '') params.set(k, String(v));
  });
  return params.toString();
}

export function ReportFilters({ filters, children, showSearch = false, searchPlaceholder = 'Cari...', path: pathProp }: any) {
  const page = usePage();
  const path = pathProp || page.url.split('?')[0];
  const hasActive = Object.values(filters || {}).some((v: any) => v !== undefined && v !== null && v !== '');
  return (
    <Card className="p-4">
      <form method="get" action={path} className="flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-end">
        <Input label="Dari Tanggal" type="date" name="from" defaultValue={filters?.from || ''} containerClassName="w-full sm:w-auto lg:w-40" />
        <Input label="Sampai Tanggal" type="date" name="to" defaultValue={filters?.to || ''} containerClassName="w-full sm:w-auto lg:w-40" />
        {showSearch && (
          <div className="min-w-0 flex-1 sm:min-w-[200px]">
            <label className="mb-1 block text-xs font-medium text-slate-600" htmlFor="report-search">Pencarian</label>
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
              <input id="report-search" name="search" defaultValue={filters?.search || ''} placeholder={searchPlaceholder} className="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15" />
            </div>
          </div>
        )}
        {children}
        <div className="flex flex-wrap gap-2">
          <Btn type="submit" variant="dark" icon={<CalendarDays className="h-4 w-4" />}>Terapkan</Btn>
          {hasActive && (
            <a href={path} className={btnClass('outline')}><RotateCcw className="h-4 w-4" /> Reset</a>
          )}
        </div>
      </form>
    </Card>
  );
}
