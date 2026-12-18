import { useEffect, useMemo, useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import { Minus, Package, Plus, Search, ShoppingCart, Trash2 } from 'lucide-react';
import { Alert, Badge, Btn, Card, Empty, FormError, Input, PageHeader, Select, useConfirm } from '../../Components/ui';
import { fmtIDR, fmtNum } from '../../lib/utils';

interface CartLine {
  item_id: number;
  name: string;
  code: string;
  unit_name: string;
  qty_unit: string;
  unit_price: string;
  discount_percent: string;
  serial_numbers: string;
  is_serialized: boolean;
}

interface QuoteLine {
  index: number;
  line_total: string;
  discount_amount: string;
  tax_amount: string;
}

interface Quote {
  subtotal: string;
  discount_amount: string;
  tax_rate: number;
  tax_amount: string;
  grand_total: string;
  lines: QuoteLine[];
}

function newIdempotencyKey() {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return 'pos-' + crypto.randomUUID();
  }
  return 'pos-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
}

export default function POS({ items, customers, salespeople, warehouses, taxes, banks }: any) {
  const confirm = useConfirm();
  const [cart, setCart] = useState<CartLine[]>([]);
  const [search, setSearch] = useState('');
  const [searchError, setSearchError] = useState('');
  const [customerId, setCustomerId] = useState('');
  const [spId, setSpId] = useState('');
  const [warehouseId, setWarehouseId] = useState<string>(() => {
    const list = warehouses || [];
    const def = list.find((w: any) => w.is_default) || list[0];
    return def ? String(def.id) : '';
  });
  const [taxCode, setTaxCode] = useState('');
  const [paymentMethod, setPaymentMethod] = useState('cash');
  const [bankId, setBankId] = useState('');
  const [reference, setReference] = useState('');
  const [payAmount, setPayAmount] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [errors, setErrors] = useState<Record<string, any>>({});
  const [quote, setQuote] = useState<Quote | null>(null);
  const [quoteLoading, setQuoteLoading] = useState(false);
  const [quoteError, setQuoteError] = useState('');
  const idemKeyRef = useRef<string>(newIdempotencyKey());
  const transactionDate = useMemo(() => new Date().toISOString().slice(0, 10), []);

  const resetIntent = () => {
    idemKeyRef.current = newIdempotencyKey();
  };

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    const list = items || [];
    if (!q) return list;
    return list.filter((i: any) => `${i.code} ${i.name} ${i.barcode || ''}`.toLowerCase().includes(q));
  }, [items, search]);

  useEffect(() => {
    if (cart.length === 0) {
      setQuote(null);
      setQuoteError('');
      setQuoteLoading(false);
      return;
    }
    const controller = new AbortController();
    setQuoteLoading(true);
    setQuoteError('');
    const timer = window.setTimeout(async () => {
      try {
        const token = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content || '';
        const res = await fetch('/sales/pos/quote', {
          method: 'POST',
          signal: controller.signal,
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-CSRF-TOKEN': token } : {}),
          },
          body: JSON.stringify({
            transaction_date: transactionDate,
            customer_id: customerId || undefined,
            tax_code: taxCode || undefined,
            items: cart.map((c) => ({
              item_id: c.item_id,
              qty_unit: c.qty_unit,
              unit_price: c.unit_price,
              discount_percent: c.discount_percent || undefined,
            })),
          }),
        });
        let data: any = null;
        try { data = await res.json(); } catch { data = null; }
        if (!res.ok) {
          const firstError = data?.errors ? (Object.values(data.errors).flat()[0] as string) : null;
          throw new Error(firstError || data?.message || 'Gagal menghitung total.');
        }
        if (!controller.signal.aborted) setQuote(data as Quote);
      } catch (err: any) {
        if (err?.name === 'AbortError' || controller.signal.aborted) return;
        setQuote(null);
        setQuoteError(err?.message || 'Gagal menghitung total. Periksa qty, harga, atau diskon.');
      } finally {
        if (!controller.signal.aborted) setQuoteLoading(false);
      }
    }, 250);
    return () => {
      controller.abort();
      window.clearTimeout(timer);
    };
  }, [cart, customerId, taxCode, transactionDate]);

  const addItem = (item: any) => {
    resetIntent();
    setSearchError('');
    setCart((prev) => {
      const ex = prev.find((c) => c.item_id === item.id);
      if (ex) {
        return prev.map((c) => c.item_id === item.id ? { ...c, qty_unit: String((parseFloat(c.qty_unit) || 0) + 1) } : c);
      }
      return [...prev, {
        item_id: item.id,
        name: item.name,
        code: item.code,
        unit_name: item.baseUnit?.name || '',
        qty_unit: '1',
        unit_price: String(item.sale_price ?? '0'),
        discount_percent: '0',
        serial_numbers: '',
        is_serialized: !!item.is_serialized,
      }];
    });
  };

  const handleSearchKeyDown = (e: any) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const term = search.trim().toLowerCase();
    if (!term) return;
    const list = items || [];
    const hit = list.find((i: any) => (i.barcode || '').toLowerCase() === term)
      || list.find((i: any) => (i.code || '').toLowerCase() === term)
      || (filtered.length === 1 ? filtered[0] : null);
    if (hit) {
      addItem(hit);
      setSearch('');
      setSearchError('');
    } else {
      setSearchError(`Item "${search.trim()}" tidak ditemukan. Periksa kembali barcode/kode.`);
    }
  };

  const updateLine = (idx: number, key: keyof CartLine, value: string) => {
    resetIntent();
    setCart((prev) => prev.map((x, j) => j === idx ? { ...x, [key]: value } : x));
  };
  const removeLine = (idx: number) => {
    resetIntent();
    setCart((prev) => prev.filter((_, j) => j !== idx));
  };
  const grossTotal = cart.reduce((s, c) => s + (parseFloat(c.qty_unit) || 0) * (parseFloat(c.unit_price) || 0), 0);
  const cartQty = cart.reduce((s, c) => s + (parseFloat(c.qty_unit) || 0), 0);

  const clearCart = async () => {
    if (cart.length === 0) return;
    const ok = await confirm({
      title: 'Kosongkan keranjang?',
      message: 'Semua item yang sudah ditambahkan ke keranjang akan dihapus.',
      confirmLabel: 'Kosongkan',
      tone: 'danger',
    });
    if (ok) {
      resetIntent();
      setCart([]);
      setPayAmount('');
      setErrors({});
    }
  };

  const grandNum = quote ? Number(quote.grand_total) : 0;
  const hasPayInput = payAmount.trim() !== '';
  const rawPay = hasPayInput ? Number(payAmount) : grandNum;
  const payInvalid = hasPayInput && (!Number.isFinite(rawPay) || rawPay < 0);
  const payValue = Number.isFinite(rawPay) ? rawPay : 0;
  const applied = quote ? Math.min(Math.max(payValue, 0), grandNum) : 0;
  const change = quote ? Math.max(payValue - grandNum, 0) : 0;
  const remaining = quote ? Math.max(grandNum - applied, 0) : 0;
  const canSubmit = !submitting && cart.length > 0 && !quoteLoading && !!quote && !quoteError && !payInvalid;

  const checkout = (e: any) => {
    e.preventDefault();
    if (!canSubmit || !quote) return;
    setSubmitting(true);
    setErrors({});
    const payload: Record<string, any> = {
      transaction_date: transactionDate,
      customer_id: customerId || undefined,
      warehouse_id: warehouseId || undefined,
      channel: 'pos',
      tax_code: taxCode || undefined,
      salesperson_ids: spId ? [Number(spId)] : [],
      idempotency_key: idemKeyRef.current,
      items: cart.map((c) => ({
        item_id: c.item_id,
        qty_unit: c.qty_unit,
        unit_price: c.unit_price,
        discount_percent: c.discount_percent || 0,
        serial_numbers: c.serial_numbers || undefined,
      })),
    };
    if (applied > 0) {
      payload.payments = [{
        method: paymentMethod,
        amount: applied.toFixed(2),
        bank_id: paymentMethod === 'bank_transfer' && bankId ? Number(bankId) : undefined,
        reference: reference.trim() || undefined,
      }];
    }
    router.post('/sales/invoices', payload, {
      preserveScroll: true,
      onError: (err: any) => setErrors(err || {}),
      onFinish: () => setSubmitting(false),
    });
  };

  return (
    <div className="space-y-5">
      <Head title="Kasir POS — iPOS Web V2" />
      <PageHeader
        title="Kasir POS"
        subtitle="Cari atau scan item lalu tambahkan ke keranjang. Total dihitung backend sebelum checkout; reprint struk tidak membuat transaksi baru."
        action={<Badge tone={cart.length > 0 ? 'indigo' : 'slate'} className="px-3 py-1 text-xs">{cart.length} item · {fmtNum(cartQty)} qty</Badge>}
      />

      <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_390px] xl:grid-cols-[minmax(0,1fr)_430px]">
        <Card className="p-4 sm:p-5">
          <div className="relative">
            <Search className="pointer-events-none absolute left-3 top-1/2 mt-2.5 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
            <Input
              label="Cari / scan barcode"
              value={search}
              onChange={(e: any) => { setSearch(e.target.value); if (searchError) setSearchError(''); }}
              onKeyDown={handleSearchKeyDown}
              placeholder="Ketik nama, kode, atau barcode lalu tekan Enter..."
              autoFocus
              containerClassName="[&_input]:pl-9"
            />
          </div>
          {searchError && <p className="mt-1.5 text-xs font-medium text-red-600" role="alert">{searchError}</p>}

          <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
            <span>Menampilkan {Math.min(filtered.length, 60)} dari {filtered.length} item</span>
            {search && (
              <button type="button" onClick={() => { setSearch(''); setSearchError(''); }} className="font-medium text-indigo-600 hover:underline">
                Hapus pencarian
              </button>
            )}
          </div>

          {filtered.length === 0 ? (
            <Empty
              icon={<Package className="h-5 w-5" />}
              title="Item tidak ditemukan"
              description="Periksa kembali kata kunci atau barcode yang dimasukkan."
              className="mt-2"
            />
          ) : (
            <div className="mt-3 grid grid-cols-1 gap-2.5 min-[420px]:grid-cols-2 sm:grid-cols-3 xl:grid-cols-4">
              {filtered.slice(0, 60).map((i: any) => (
                <button
                  key={i.id}
                  type="button"
                  onClick={() => addItem(i)}
                  className="group flex flex-col rounded-xl border border-slate-200 bg-white p-3 text-left transition hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
                >
                  {i.image_path ? (
                    <img src={`/storage/${i.image_path}`} alt="" className="mb-2 h-20 w-full rounded-lg object-cover" />
                  ) : (
                    <div className="mb-2 flex h-20 w-full items-center justify-center rounded-lg bg-slate-100 text-slate-300">
                      <Package className="h-7 w-7" aria-hidden="true" />
                    </div>
                  )}
                  <div className="line-clamp-2 min-h-[2.5rem] text-sm font-medium leading-snug text-slate-800 group-hover:text-indigo-700">{i.name}</div>
                  <div className="mt-1 flex items-center justify-between gap-1 text-xs">
                    <span className="truncate text-slate-400">{i.code}{i.barcode ? ` · ${i.barcode}` : ''}</span>
                    {i.is_serialized && <span className="shrink-0 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Serial</span>}
                  </div>
                  <div className="mt-1.5 text-sm font-semibold tabular-nums text-slate-900">Rp {fmtIDR(i.sale_price)}</div>
                </button>
              ))}
            </div>
          )}
        </Card>

        <Card className="overflow-hidden lg:sticky lg:top-20">
          <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <div className="flex items-center gap-2">
              <ShoppingCart className="h-4 w-4 text-indigo-600" aria-hidden="true" />
              <h2 className="text-sm font-semibold text-slate-800">Keranjang</h2>
              {cart.length > 0 && <Badge tone="indigo">{fmtNum(cartQty)} qty</Badge>}
            </div>
            {cart.length > 0 && (
              <button type="button" onClick={clearCart} className="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:underline">
                <Trash2 className="h-3.5 w-3.5" /> Kosongkan
              </button>
            )}
          </div>

          <div className="max-h-[42vh] overflow-y-auto px-4 py-3">
            {cart.length === 0 ? (
              <Empty icon={<ShoppingCart className="h-5 w-5" />} title="Keranjang kosong" description="Pilih item di sebelah kiri untuk mulai transaksi." className="py-8" />
            ) : (
              <ul className="divide-y divide-slate-100">
                {cart.map((c, idx) => {
                  const gross = (parseFloat(c.qty_unit) || 0) * (parseFloat(c.unit_price) || 0);
                  const line = quote?.lines?.[idx];
                  const lineTotal = line ? Number(line.line_total) : gross;
                  const lineDiscount = line ? Number(line.discount_amount) : 0;
                  return (
                    <li key={`${c.item_id}-${idx}`} className="py-3 first:pt-0 last:pb-0">
                      <div className="flex items-start justify-between gap-2">
                        <div className="min-w-0">
                          <div className="truncate text-sm font-medium text-slate-800">{c.name}</div>
                          <div className="text-xs text-slate-400">{c.code} · Rp {fmtIDR(c.unit_price)}{c.unit_name ? ` / ${c.unit_name}` : ''}</div>
                          {lineDiscount > 0 && <div className="text-[11px] text-emerald-600">Diskon -Rp {fmtIDR(lineDiscount)}</div>}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                          <span className="text-sm font-semibold tabular-nums text-slate-800">Rp {fmtIDR(lineTotal)}</span>
                          <button type="button" onClick={() => removeLine(idx)} className="rounded-md p-1 text-slate-400 transition hover:bg-red-50 hover:text-red-600" aria-label={`Hapus ${c.name} dari keranjang`}>
                            <Trash2 className="h-3.5 w-3.5" />
                          </button>
                        </div>
                      </div>
                      <div className="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <div className="flex items-center rounded-lg border border-slate-300 bg-white">
                          <button type="button" className="px-2 py-1.5 text-slate-500 hover:text-indigo-600" onClick={() => updateLine(idx, 'qty_unit', String(Math.max(0, (parseFloat(c.qty_unit) || 0) - 1)))} aria-label="Kurangi qty">
                            <Minus className="h-3.5 w-3.5" />
                          </button>
                          <input
                            aria-label={`Qty ${c.name}`}
                            inputMode="decimal"
                            value={c.qty_unit}
                            onChange={(e) => updateLine(idx, 'qty_unit', e.target.value)}
                            className="w-full min-w-0 border-0 bg-transparent px-1 py-1.5 text-center text-xs tabular-nums outline-none"
                          />
                          <button type="button" className="px-2 py-1.5 text-slate-500 hover:text-indigo-600" onClick={() => updateLine(idx, 'qty_unit', String((parseFloat(c.qty_unit) || 0) + 1))} aria-label="Tambah qty">
                            <Plus className="h-3.5 w-3.5" />
                          </button>
                        </div>
                        <input
                          aria-label={`Diskon persen ${c.name}`}
                          inputMode="decimal"
                          placeholder="Diskon %"
                          value={c.discount_percent}
                          onChange={(e) => updateLine(idx, 'discount_percent', e.target.value)}
                          className="min-w-0 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15"
                        />
                        <input
                          aria-label={`Serial ${c.name}`}
                          placeholder={c.is_serialized ? 'Serial wajib (pisahkan koma)' : 'Serial (opsional)'}
                          value={c.serial_numbers}
                          onChange={(e) => updateLine(idx, 'serial_numbers', e.target.value)}
                          className="col-span-2 min-w-0 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 sm:col-span-1"
                        />
                      </div>
                    </li>
                  );
                })}
              </ul>
            )}
          </div>

          <form onSubmit={checkout} className="space-y-3 border-t border-slate-100 bg-slate-50/60 px-4 py-4">
            {Object.keys(errors).length > 0 && <FormError errors={errors} />}
            {quoteError && <Alert tone="error" title="Gagal menghitung total">{quoteError}</Alert>}

            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
              {(customers || []).length > 0 && (
                <Select label="Pelanggan (opsional)" value={customerId} onChange={(e: any) => { resetIntent(); setCustomerId(e.target.value); }} containerClassName="sm:col-span-2">
                  <option value="">Umum</option>
                  {(customers || []).map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </Select>
              )}
              {(salespeople || []).length > 0 && (
                <Select label="Sales (opsional)" value={spId} onChange={(e: any) => { resetIntent(); setSpId(e.target.value); }}>
                  <option value="">—</option>
                  {(salespeople || []).map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </Select>
              )}
              <Select label="Gudang" value={warehouseId} onChange={(e: any) => { resetIntent(); setWarehouseId(e.target.value); }} containerClassName={(salespeople || []).length === 0 ? 'sm:col-span-2' : ''}>
                <option value="">Default sistem</option>
                {(warehouses || []).map((w: any) => <option key={w.id} value={w.id}>{w.name}{w.is_default ? ' (default)' : ''}</option>)}
              </Select>
              <Select label="Pajak" value={taxCode} onChange={(e: any) => { resetIntent(); setTaxCode(e.target.value); }} containerClassName="sm:col-span-2">
                <option value="">Tanpa pajak</option>
                {(taxes || []).map((t: any) => <option key={t.id} value={t.code}>{t.code} — {t.name || 'Pajak'} ({fmtNum(t.rate_percent)}%)</option>)}
              </Select>
            </div>

            <div className="space-y-1.5 rounded-lg border border-slate-200 bg-white p-3 text-sm">
              <div className="flex items-center justify-between gap-2 text-slate-600">
                <span>Subtotal</span>
                <span className="tabular-nums">Rp {fmtIDR(quote ? quote.subtotal : grossTotal)}</span>
              </div>
              <div className="flex items-center justify-between gap-2 text-slate-600">
                <span>Diskon</span>
                <span className="tabular-nums text-emerald-700">-Rp {fmtIDR(quote ? quote.discount_amount : 0)}</span>
              </div>
              <div className="flex items-center justify-between gap-2 text-slate-600">
                <span>Pajak{quote && Number(quote.tax_rate) > 0 ? ` (${fmtNum(quote.tax_rate)}%)` : ''}</span>
                <span className="tabular-nums">Rp {fmtIDR(quote ? quote.tax_amount : 0)}</span>
              </div>
              <div className="flex items-baseline justify-between gap-2 border-t border-slate-100 pt-1.5">
                <span className="font-medium text-slate-700">Grand Total</span>
                <span className="text-lg font-bold tabular-nums text-slate-900">
                  {quoteLoading ? <span className="text-sm font-normal text-slate-400">Menghitung...</span> : `Rp ${fmtIDR(quote ? quote.grand_total : grossTotal)}`}
                </span>
              </div>
            </div>

            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
              <Select label="Metode Bayar" value={paymentMethod} onChange={(e: any) => { resetIntent(); setPaymentMethod(e.target.value); }}>
                <option value="cash">Tunai</option>
                <option value="card">Kartu</option>
                <option value="bank_transfer">Transfer Bank</option>
                <option value="e_money">E-Money</option>
                <option value="other">Lainnya</option>
              </Select>
              {paymentMethod === 'bank_transfer' && (banks || []).length > 0 ? (
                <Select label="Bank" value={bankId} onChange={(e: any) => setBankId(e.target.value)}>
                  <option value="">—</option>
                  {(banks || []).map((b: any) => <option key={b.id} value={b.id}>{b.code} — {b.name}</option>)}
                </Select>
              ) : (
                <Input label="Referensi (opsional)" value={reference} onChange={(e: any) => setReference(e.target.value)} placeholder="No. kartu / ref" />
              )}
            </div>
            {paymentMethod === 'bank_transfer' && (banks || []).length > 0 && (
              <Input label="Referensi (opsional)" value={reference} onChange={(e: any) => setReference(e.target.value)} placeholder="No. referensi transfer" />
            )}

            <div>
              <div className="flex items-end gap-2">
                <Input
                  label="Uang Dibayar"
                  type="number"
                  inputMode="decimal"
                  step="0.01"
                  min="0"
                  value={payAmount}
                  onChange={(e: any) => setPayAmount(e.target.value)}
                  placeholder={quote ? `Bayar penuh: ${fmtIDR(quote.grand_total)}` : 'Kosongkan untuk bayar penuh'}
                  containerClassName="flex-1"
                  hint="Kosongkan untuk membayar pas sebesar grand total."
                />
                <Btn type="button" variant="outline" size="sm" className="mb-6 shrink-0" onClick={() => setPayAmount(quote ? String(quote.grand_total) : '')} disabled={!quote}>
                  Bayar Pas
                </Btn>
              </div>
              {payInvalid && <p className="mt-1 text-xs font-medium text-red-600">Jumlah bayar tidak valid.</p>}
              {quote && !payInvalid && change > 0 && (
                <div className="mt-2 flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                  <span>Kembalian</span>
                  <span className="font-semibold tabular-nums">Rp {fmtIDR(change)}</span>
                </div>
              )}
              {quote && !payInvalid && remaining > 0 && (
                <div className="mt-2 flex items-center justify-between rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                  <span>Sisa Piutang</span>
                  <span className="font-semibold tabular-nums">Rp {fmtIDR(remaining)}</span>
                </div>
              )}
            </div>

            <Btn type="submit" className="w-full" size="lg" loading={submitting} disabled={!canSubmit}>
              {submitting ? 'Memproses Checkout...' : quoteLoading ? 'Menghitung Total...' : 'Checkout POS'}
            </Btn>
          </form>
        </Card>
      </div>
    </div>
  );
}
