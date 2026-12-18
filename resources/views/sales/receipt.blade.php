<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px} table{width:100%;border-collapse:collapse} th,td{border-bottom:1px solid #ccc;padding:4px;text-align:left}</style></head><body>
<h2>Struk Penjualan {{ $invoice->document_number }}</h2>
<p>{{ $invoice->customer_name ?: 'Umum' }} — {{ $invoice->posted_at?->format('Y-m-d H:i') }}</p>
<table><tr><th>Item</th><th>Qty</th><th>Harga</th><th>Total</th></tr>
@foreach($invoice->items as $i)<tr><td>{{ $i->item_name }}</td><td>{{ $i->qty_unit }}</td><td>{{ $i->unit_price }}</td><td>{{ $i->line_total }}</td></tr>@endforeach
</table><p>Total: {{ $invoice->grand_total }} | Bayar: {{ $invoice->paid_amount }} | Sisa: {{ $invoice->outstanding }}</p>
</body></html>
