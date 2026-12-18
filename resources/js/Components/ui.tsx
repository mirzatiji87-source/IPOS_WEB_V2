import { createContext, useCallback, useContext, useEffect, useId, useRef, useState, type ReactNode } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
  AlertCircle, AlertTriangle, CheckCircle2, ChevronLeft, ChevronRight, ChevronRight as CrumbIcon,
  ImageOff, Info, Inbox, Loader2, X, XCircle,
} from 'lucide-react';

export function cn(...parts: Array<string | false | null | undefined>) {
  return parts.filter(Boolean).join(' ');
}

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <div className={cn('rounded-xl border border-slate-200/80 bg-white shadow-sm', className)}>{children}</div>;
}

const BTN_VARIANTS: Record<string, string> = {
  primary: 'bg-indigo-600 text-white shadow-sm hover:bg-indigo-700 active:bg-indigo-800',
  secondary: 'bg-slate-100 text-slate-700 hover:bg-slate-200 active:bg-slate-300',
  outline: 'border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 active:bg-slate-100',
  ghost: 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
  danger: 'bg-red-600 text-white shadow-sm hover:bg-red-700 active:bg-red-800',
  success: 'bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 active:bg-emerald-800',
  dark: 'bg-slate-800 text-white shadow-sm hover:bg-slate-700 active:bg-slate-900',
};

const BTN_SIZES: Record<string, string> = {
  sm: 'px-2.5 py-1.5 text-xs',
  md: 'px-3.5 py-2 text-sm',
  lg: 'px-4 py-2.5 text-sm',
};

export function btnClass(variant: keyof typeof BTN_VARIANTS | string = 'primary', size: keyof typeof BTN_SIZES | string = 'md', extra = '') {
  return cn(
    'inline-flex items-center justify-center gap-1.5 rounded-lg font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50 whitespace-nowrap',
    BTN_VARIANTS[variant] || BTN_VARIANTS.primary,
    BTN_SIZES[size] || BTN_SIZES.md,
    extra,
  );
}

export function Btn({
  children, onClick, type = 'button', className = '', disabled, variant, size = 'md', loading = false, icon, ...rest
}: any) {
  const hasCustomColor = !!className && /\b(bg-|text-|border-)/.test(className);
  const colorClass = hasCustomColor ? '' : (BTN_VARIANTS[variant || 'primary'] || BTN_VARIANTS.primary);
  return (
    <button
      type={type}
      onClick={onClick}
      disabled={disabled || loading}
      aria-busy={loading || undefined}
      className={cn(
        'inline-flex items-center justify-center gap-1.5 rounded-lg font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-50 whitespace-nowrap',
        colorClass,
        BTN_SIZES[size] || BTN_SIZES.md,
        className,
      )}
      {...rest}
    >
      {loading ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> : icon}
      {children}
    </button>
  );
}

const CONTROL_BASE = 'w-full min-w-0 rounded-lg border bg-white px-3 py-2 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500';

export function Input({ label, error, hint, required, className = '', containerClassName = '', id, ...props }: any) {
  const autoId = useId();
  const inputId = id || autoId;
  return (
    <label className={cn('block min-w-0', containerClassName)} htmlFor={inputId}>
      {label && (
        <span className="mb-1 flex items-center gap-1 text-xs font-medium text-slate-600">
          {label}
          {required && <span className="text-red-500" aria-hidden="true">*</span>}
        </span>
      )}
      <input
        id={inputId}
        required={required}
        aria-invalid={error ? true : undefined}
        {...props}
        className={cn(CONTROL_BASE, error ? 'border-red-300 focus:border-red-400 focus:ring-red-500/15' : 'border-slate-300', className)}
      />
      {hint && !error && <span className="mt-1 block text-xs text-slate-400">{hint}</span>}
      {error && <span className="mt-1 block text-xs text-red-600" role="alert">{String(error)}</span>}
    </label>
  );
}

export function Textarea({ label, error, hint, required, className = '', containerClassName = '', id, rows = 3, ...props }: any) {
  const autoId = useId();
  const inputId = id || autoId;
  return (
    <label className={cn('block min-w-0', containerClassName)} htmlFor={inputId}>
      {label && (
        <span className="mb-1 flex items-center gap-1 text-xs font-medium text-slate-600">
          {label}
          {required && <span className="text-red-500" aria-hidden="true">*</span>}
        </span>
      )}
      <textarea
        id={inputId}
        rows={rows}
        required={required}
        aria-invalid={error ? true : undefined}
        {...props}
        className={cn(CONTROL_BASE, 'resize-y', error ? 'border-red-300 focus:border-red-400 focus:ring-red-500/15' : 'border-slate-300', className)}
      />
      {hint && !error && <span className="mt-1 block text-xs text-slate-400">{hint}</span>}
      {error && <span className="mt-1 block text-xs text-red-600" role="alert">{String(error)}</span>}
    </label>
  );
}

export function Select({ label, error, hint, required, children, className = '', containerClassName = '', id, ...props }: any) {
  const autoId = useId();
  const inputId = id || autoId;
  return (
    <label className={cn('block min-w-0', containerClassName)} htmlFor={inputId}>
      {label && (
        <span className="mb-1 flex items-center gap-1 text-xs font-medium text-slate-600">
          {label}
          {required && <span className="text-red-500" aria-hidden="true">*</span>}
        </span>
      )}
      <select
        id={inputId}
        required={required}
        aria-invalid={error ? true : undefined}
        {...props}
        className={cn(CONTROL_BASE, 'appearance-auto pr-8', error ? 'border-red-300 focus:border-red-400 focus:ring-red-500/15' : 'border-slate-300', className)}
      >
        {children}
      </select>
      {hint && !error && <span className="mt-1 block text-xs text-slate-400">{hint}</span>}
      {error && <span className="mt-1 block text-xs text-red-600" role="alert">{String(error)}</span>}
    </label>
  );
}

export function Checkbox({ label, checked, onChange, disabled, className = '', hint }: any) {
  return (
    <label className={cn('flex cursor-pointer items-start gap-2.5 text-sm text-slate-700', disabled && 'cursor-not-allowed opacity-60', className)}>
      <input
        type="checkbox"
        checked={!!checked}
        onChange={onChange}
        disabled={disabled}
        className="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 accent-indigo-600 focus:ring-2 focus:ring-indigo-500/30"
      />
      <span>
        <span className="font-medium">{label}</span>
        {hint && <span className="mt-0.5 block text-xs font-normal text-slate-400">{hint}</span>}
      </span>
    </label>
  );
}

const BADGE_TONES: Record<string, string> = {
  slate: 'bg-slate-100 text-slate-700 ring-slate-500/10',
  gray: 'bg-slate-100 text-slate-700 ring-slate-500/10',
  green: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  amber: 'bg-amber-50 text-amber-700 ring-amber-600/20',
  yellow: 'bg-amber-50 text-amber-700 ring-amber-600/20',
  orange: 'bg-orange-50 text-orange-700 ring-orange-600/20',
  red: 'bg-red-50 text-red-700 ring-red-600/20',
  rose: 'bg-red-50 text-red-700 ring-red-600/20',
  blue: 'bg-blue-50 text-blue-700 ring-blue-600/20',
  indigo: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
  violet: 'bg-violet-50 text-violet-700 ring-violet-600/20',
  purple: 'bg-violet-50 text-violet-700 ring-violet-600/20',
  teal: 'bg-teal-50 text-teal-700 ring-teal-600/20',
  cyan: 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
};

export function Badge({ children, tone = 'slate', className = '' }: { children: ReactNode; tone?: string; className?: string }) {
  return <span className={cn('inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset', BADGE_TONES[tone] || BADGE_TONES.slate, className)}>{children}</span>;
}

export function statusTone(status?: string | null): string {
  const s = String(status || '').toLowerCase();
  if (['posted', 'active', 'paid', 'lunas', 'closed', 'approved', 'success', 'balanced', 'completed', 'fulfilled', 'done', 'received', 'closed_period'].includes(s)) return 'green';
  if (['open', 'draft', 'pending', 'process', 'processing', 'partially_received', 'partial', 'unpaid', 'belum', 'needs_reprocess', 'warning'].includes(s)) return 'amber';
  if (['cancelled', 'canceled', 'void', 'rejected', 'failed', 'inactive', 'nonaktif', 'blocked', 'error'].includes(s)) return 'red';
  if (['pos', 'backoffice', 'quotation'].includes(s)) return 'indigo';
  return 'slate';
}

export function StatusBadge({ status, children, className = '' }: { status?: string | null; children?: ReactNode; className?: string }) {
  const label = children ?? (status ? String(status).replace(/_/g, ' ') : '—');
  return <Badge tone={statusTone(status)} className={className}>{label}</Badge>;
}

export function Empty({
  text = 'Belum ada data.', title, description, action, icon, className = '',
}: { text?: string; title?: string; description?: string; action?: ReactNode; icon?: ReactNode; className?: string }) {
  return (
    <div className={cn('flex flex-col items-center justify-center px-4 py-10 text-center sm:py-12', className)}>
      <div className="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
        {icon || <Inbox className="h-5 w-5" aria-hidden="true" />}
      </div>
      <p className="text-sm font-semibold text-slate-700">{title || text}</p>
      {description && <p className="mt-1 max-w-sm text-xs leading-relaxed text-slate-500">{description}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  );
}

export function ItemPhoto({
  path, alt = '', className = '', iconClassName = 'h-4 w-4',
}: { path?: string | null; alt?: string; className?: string; iconClassName?: string }) {
  const [failed, setFailed] = useState(false);
  const src = path ? (/^(https?:)?\/\//.test(path) || path.startsWith('/') ? path : `/storage/${path}`) : null;

  useEffect(() => { setFailed(false); }, [src]);

  if (!src || failed) {
    return (
      <span className={cn('flex items-center justify-center bg-slate-100 text-slate-400', className)} aria-hidden="true">
        <ImageOff className={iconClassName} />
      </span>
    );
  }
  return <img src={src} alt={alt} loading="lazy" className={className} onError={() => setFailed(true)} />;
}

export function Pagination({ meta }: any) {
  const page = usePage();
  if (!meta || !meta.last_page || meta.last_page <= 1) return null;

  const makeHref = (p: number) => {
    const raw = (page.url || '').split('?')[1] || '';
    const params = new URLSearchParams(raw);
    params.set('page', String(p));
    const qs = params.toString();
    const base = (page.url || '').split('?')[0] || '';
    return qs ? `${base}?${qs}` : base;
  };

  const last = Number(meta.last_page);
  const cur = Number(meta.current_page);
  const pages: Array<number | 'ellipsis'> = [];
  if (last <= 7) {
    for (let i = 1; i <= last; i++) pages.push(i);
  } else {
    const windowStart = Math.max(2, cur - 1);
    const windowEnd = Math.min(last - 1, cur + 1);
    pages.push(1);
    if (windowStart > 2) pages.push('ellipsis');
    for (let i = windowStart; i <= windowEnd; i++) pages.push(i);
    if (windowEnd < last - 1) pages.push('ellipsis');
    pages.push(last);
  }

  return (
    <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-xs text-slate-500 sm:flex-row">
      <span>
        Halaman <b className="text-slate-700">{meta.current_page}</b> dari <b className="text-slate-700">{meta.last_page}</b>
        <span className="mx-1.5 text-slate-300">•</span>
        Total <b className="text-slate-700">{meta.total}</b> data
      </span>
      <nav className="flex items-center gap-1" aria-label="Navigasi halaman">
        {cur > 1 ? (
          <Link href={makeHref(cur - 1)} preserveScroll preserveState className="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" aria-label="Halaman sebelumnya">
            <ChevronLeft className="h-4 w-4" />
          </Link>
        ) : (
          <span className="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-100 text-slate-300" aria-hidden="true"><ChevronLeft className="h-4 w-4" /></span>
        )}
        {pages.map((p, idx) => p === 'ellipsis' ? (
          <span key={`e-${idx}`} className="px-1.5 text-slate-400">…</span>
        ) : (
          <Link
            key={p}
            href={makeHref(p)}
            preserveScroll
            preserveState
            aria-current={p === cur ? 'page' : undefined}
            className={cn(
              'inline-flex h-8 min-w-8 items-center justify-center rounded-md border px-2 text-xs font-medium transition',
              p === cur ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50',
            )}
          >
            {p}
          </Link>
        ))}
        {cur < last ? (
          <Link href={makeHref(cur + 1)} preserveScroll preserveState className="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" aria-label="Halaman berikutnya">
            <ChevronRight className="h-4 w-4" />
          </Link>
        ) : (
          <span className="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-100 text-slate-300" aria-hidden="true"><ChevronRight className="h-4 w-4" /></span>
        )}
      </nav>
    </div>
  );
}

const ALERT_TONES: Record<string, { wrap: string; icon: ReactNode }> = {
  success: { wrap: 'border-emerald-200 bg-emerald-50 text-emerald-800', icon: <CheckCircle2 className="h-4 w-4 text-emerald-600" /> },
  error: { wrap: 'border-red-200 bg-red-50 text-red-800', icon: <XCircle className="h-4 w-4 text-red-600" /> },
  warning: { wrap: 'border-amber-200 bg-amber-50 text-amber-800', icon: <AlertTriangle className="h-4 w-4 text-amber-600" /> },
  info: { wrap: 'border-blue-200 bg-blue-50 text-blue-800', icon: <Info className="h-4 w-4 text-blue-600" /> },
};

export function Alert({
  tone = 'info', title, children, onClose, className = '', role,
}: { tone?: 'success' | 'error' | 'warning' | 'info' | string; title?: ReactNode; children?: ReactNode; onClose?: () => void; className?: string; role?: string }) {
  const conf = ALERT_TONES[tone] || ALERT_TONES.info;
  return (
    <div className={cn('flex items-start gap-2.5 rounded-lg border px-3.5 py-3 text-sm', conf.wrap, className)} role={role || (tone === 'error' ? 'alert' : 'status')}>
      <span className="mt-0.5 shrink-0">{conf.icon}</span>
      <div className="min-w-0 flex-1">
        {title && <div className="font-semibold">{title}</div>}
        <div className={cn(!!title && 'mt-0.5 text-xs leading-relaxed')}>{children}</div>
      </div>
      {onClose && (
        <button type="button" onClick={onClose} className="shrink-0 rounded p-0.5 opacity-70 transition hover:bg-black/5 hover:opacity-100" aria-label="Tutup notifikasi">
          <X className="h-4 w-4" />
        </button>
      )}
    </div>
  );
}

export function Flash() {
  const page = usePage<any>();
  const flash = page.props.flash?.message as { type?: string; text?: string } | undefined;
  const [dismissed, setDismissed] = useState<string>('');
  if (!flash?.text) return null;
  const key = `${flash.type || 'success'}:${flash.text}`;
  if (dismissed === key) return null;
  return (
    <div className="mb-4">
      <Alert tone={flash.type === 'error' ? 'error' : 'success'} onClose={() => setDismissed(key)}>
        {flash.text}
      </Alert>
    </div>
  );
}

export function PageHeader({
  title, subtitle, action, breadcrumbs, icon, className = '',
}: { title: ReactNode; subtitle?: ReactNode; action?: ReactNode; breadcrumbs?: Array<{ label: string; href?: string }>; icon?: ReactNode; className?: string }) {
  return (
    <div className={cn('flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between', className)}>
      <div className="min-w-0">
        {breadcrumbs && breadcrumbs.length > 0 && (
          <nav className="mb-2 flex flex-wrap items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
            {breadcrumbs.map((b, i) => (
              <span key={`${b.label}-${i}`} className="inline-flex items-center gap-1">
                {i > 0 && <CrumbIcon className="h-3 w-3 text-slate-300" aria-hidden="true" />}
                {b.href ? <Link href={b.href} className="transition hover:text-indigo-600">{b.label}</Link> : <span className="text-slate-700">{b.label}</span>}
              </span>
            ))}
          </nav>
        )}
        <div className="flex items-start gap-2.5">
          {icon && <span className="mt-0.5 hidden h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 sm:flex">{icon}</span>}
          <div className="min-w-0">
            <h1 className="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{title}</h1>
            {subtitle && <p className="mt-1 max-w-3xl text-sm leading-relaxed text-slate-500">{subtitle}</p>}
          </div>
        </div>
      </div>
      {action && <div className="flex shrink-0 flex-wrap items-center gap-2">{action}</div>}
    </div>
  );
}

export function SectionCard({
  title, subtitle, action, children, className = '', bodyClassName = 'p-4 sm:p-5',
}: { title?: ReactNode; subtitle?: ReactNode; action?: ReactNode; children: ReactNode; className?: string; bodyClassName?: string }) {
  return (
    <Card className={className}>
      {(title || action) && (
        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 sm:px-5">
          <div className="min-w-0">
            {title && <h2 className="text-sm font-semibold text-slate-800">{title}</h2>}
            {subtitle && <p className="mt-0.5 text-xs text-slate-500">{subtitle}</p>}
          </div>
          {action && <div className="flex flex-wrap items-center gap-2">{action}</div>}
        </div>
      )}
      <div className={bodyClassName}>{children}</div>
    </Card>
  );
}

const MODAL_SIZES: Record<string, string> = {
  sm: 'max-w-sm',
  md: 'max-w-lg',
  lg: 'max-w-2xl',
  xl: 'max-w-3xl',
};

export function Modal({
  open, onClose, title, description, children, footer, size = 'md', className = '',
}: { open: boolean; onClose: () => void; title?: ReactNode; description?: ReactNode; children: ReactNode; footer?: ReactNode; size?: keyof typeof MODAL_SIZES | string; className?: string }) {
  const titleId = useId();
  const panelRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = prev;
    };
  }, [open, onClose]);

  if (!open) return null;
  return (
    <div
      className="fixed inset-0 z-[70] flex items-end justify-center bg-slate-900/50 p-0 backdrop-blur-[1px] sm:items-center sm:p-4"
      onMouseDown={(e) => { if (e.target === e.currentTarget) onClose(); }}
      role="presentation"
    >
      <div
        ref={panelRef}
        role="dialog"
        aria-modal="true"
        aria-labelledby={title ? titleId : undefined}
        className={cn('flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl', MODAL_SIZES[size] || MODAL_SIZES.md, className)}
      >
        {title && (
          <div className="flex items-start justify-between gap-3 border-b border-slate-100 px-4 py-3.5 sm:px-5">
            <div className="min-w-0">
              <h2 id={titleId} className="text-base font-semibold text-slate-900">{title}</h2>
              {description && <p className="mt-0.5 text-xs leading-relaxed text-slate-500">{description}</p>}
            </div>
            <button type="button" onClick={onClose} className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup dialog">
              <X className="h-4 w-4" />
            </button>
          </div>
        )}
        <div className="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-5">{children}</div>
        {footer && <div className="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:px-5">{footer}</div>}
      </div>
    </div>
  );
}

export type ConfirmOptions = {
  title: string;
  message?: ReactNode;
  confirmLabel?: string;
  cancelLabel?: string;
  tone?: 'danger' | 'primary';
};

const ConfirmContext = createContext<(opts: ConfirmOptions) => Promise<boolean>>(
  async (opts) => (typeof window !== 'undefined' ? window.confirm(opts.title) : false),
);

export function ConfirmProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<{ opts: ConfirmOptions; resolve: (v: boolean) => void } | null>(null);
  const confirm = useCallback((opts: ConfirmOptions) => new Promise<boolean>((resolve) => setState({ opts, resolve })), []);
  const close = (result: boolean) => {
    state?.resolve(result);
    setState(null);
  };
  const danger = (state?.opts.tone || 'danger') === 'danger';
  return (
    <ConfirmContext.Provider value={confirm}>
      {children}
      <Modal
        open={!!state}
        onClose={() => close(false)}
        title={state?.opts.title}
        size="sm"
        footer={(
          <>
            <Btn variant="outline" onClick={() => close(false)}>{state?.opts.cancelLabel || 'Batal'}</Btn>
            <Btn variant={danger ? 'danger' : 'primary'} onClick={() => close(true)} autoFocus>{state?.opts.confirmLabel || 'Ya, lanjutkan'}</Btn>
          </>
        )}
      >
        <div className="flex items-start gap-3">
          <span className={cn('flex h-10 w-10 shrink-0 items-center justify-center rounded-full', danger ? 'bg-red-50 text-red-600' : 'bg-indigo-50 text-indigo-600')}>
            {danger ? <AlertTriangle className="h-5 w-5" /> : <AlertCircle className="h-5 w-5" />}
          </span>
          <div className="min-w-0 pt-1 text-sm leading-relaxed text-slate-600">{state?.opts.message}</div>
        </div>
      </Modal>
    </ConfirmContext.Provider>
  );
}

export function useConfirm() {
  return useContext(ConfirmContext);
}

export function Table({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <table className={cn('w-full min-w-[640px] text-left text-sm', className)}>{children}</table>;
}

export function Thead({ children }: { children: ReactNode }) {
  return <thead className="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold uppercase tracking-wide text-slate-500">{children}</thead>;
}

export function Tbody({ children }: { children: ReactNode }) {
  return <tbody className="divide-y divide-slate-100">{children}</tbody>;
}

export function Tr({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <tr className={cn('transition-colors hover:bg-slate-50/70', className)}>{children}</tr>;
}

export function Th({ children, className = '', ...rest }: any) {
  return <th scope="col" className={cn('whitespace-nowrap px-4 py-3 text-left', className)} {...rest}>{children}</th>;
}

export function Td({ children, className = '', ...rest }: any) {
  return <td className={cn('px-4 py-3 align-middle text-slate-700', className)} {...rest}>{children}</td>;
}

export function TableWrap({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <div className={cn('-mx-px overflow-x-auto', className)}>{children}</div>;
}

export function FormError({ errors, className = '' }: { errors?: Record<string, any>; className?: string }) {
  const messages = Object.values(errors || {}).filter(Boolean).map(String);
  if (messages.length === 0) return null;
  return (
    <Alert tone="error" className={className} title="Periksa kembali data berikut:">
      <ul className="list-inside list-disc space-y-0.5">
        {messages.map((m, i) => <li key={i}>{m}</li>)}
      </ul>
    </Alert>
  );
}

export function Spinner({ className = 'h-5 w-5' }: { className?: string }) {
  return <Loader2 className={cn('animate-spin text-indigo-600', className)} aria-hidden="true" />;
}
