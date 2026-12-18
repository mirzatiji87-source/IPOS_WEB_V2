import { type ReactNode } from 'react';

export default function AuthLayout({ children }: { children: ReactNode }) {
  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-slate-100 p-4">
      <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(79,70,229,0.12),transparent_55%)]" aria-hidden="true" />
      <div className="relative w-full max-w-md rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">{children}</div>
      <p className="absolute bottom-4 left-0 right-0 text-center text-[11px] text-slate-400">iPOS Web V2 — Sistem Kasir &amp; ERP</p>
    </div>
  );
}
