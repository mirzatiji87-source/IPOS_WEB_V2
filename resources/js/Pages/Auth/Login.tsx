import { Head, useForm } from '@inertiajs/react';
import { Lock, LogIn, ShieldCheck } from 'lucide-react';
import { Btn, Checkbox, Input } from '../../Components/ui';

export default function Login() {
  const form = useForm({ email: '', password: '', remember: false });
  const submit = (e: any) => { e.preventDefault(); form.post('/login'); };
  return (
    <div>
      <Head title="Masuk" />
      <div className="mb-6 text-center">
        <div className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
          <Lock className="h-6 w-6" />
        </div>
        <h1 className="text-xl font-bold tracking-tight text-slate-900">iPOS Web V2</h1>
        <p className="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan ke sistem</p>
      </div>
      <form onSubmit={submit} className="space-y-3.5">
        <Input
          label="Email / Username"
          type="text"
          value={form.data.email}
          onChange={(e: any) => form.setData('email', e.target.value)}
          error={form.errors.email}
          required
          autoFocus
          autoComplete="username"
          placeholder="nama@perusahaan.com"
        />
        <Input
          label="Kata Sandi"
          type="password"
          value={form.data.password}
          onChange={(e: any) => form.setData('password', e.target.value)}
          error={form.errors.password}
          required
          autoComplete="current-password"
          placeholder="Masukkan kata sandi"
        />
        <div className="flex items-center justify-between gap-2">
          <Checkbox label="Ingat saya" checked={form.data.remember} onChange={(e: any) => form.setData('remember', e.target.checked)} />
        </div>
        <Btn type="submit" loading={form.processing} size="lg" className="w-full" icon={<LogIn className="h-4 w-4" />}>
          {form.processing ? 'Memproses...' : 'Masuk'}
        </Btn>
      </form>
      <div className="mt-5 flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2.5 text-xs leading-relaxed text-slate-500">
        <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
        <span>Gunakan akun yang diberikan administrator. Hubungi admin jika lupa kata sandi.</span>
      </div>
    </div>
  );
}
