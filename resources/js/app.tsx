import { createInertiaApp } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import AuthLayout from './Layouts/AuthLayout';
import AppLayout from './Layouts/AppLayout';
import '../css/app.css';

const appName = 'iPOS Web V2';

createInertiaApp({
  title: (title) => (title ? `${title} — ${appName}` : appName),
  resolve: (name): ResolvedComponent => {
    const pages = import.meta.glob('./Pages/**/*.tsx', { eager: true });
    const page = pages[`./Pages/${name}.tsx`];
    if (!page) throw new Error(`Page not found: ${name}`);
    const mod = page as { default: ResolvedComponent };
    mod.default.layout =
      mod.default.layout ??
      ((children: any) => {
        if (name.startsWith('Auth/')) return <AuthLayout>{children}</AuthLayout>;
        return <AppLayout>{children}</AppLayout>;
      });
    return mod.default;
  },
  setup({ el, App, props }) {
    if (!el) return;
    createRoot(el).render(<App {...props} />);
  },
  progress: { color: '#4F46E5' },
});
