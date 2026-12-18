<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px} table{width:100%;border-collapse:collapse} th,td{border:1px solid #999;padding:4px;text-align:left}</style></head><body>
<h2>Quotation / Sales Order {{ $order->document_number }}</h2>
<p>{{ $order->customer_name }} — {{ $order->transaction_date?->format('Y-m-d') }}</p>
<table><tr><th>Item</th><th>Qty</th><th>Harga</th><th>Total</th></tr>
@foreach($order->items as $i)<tr><td>{{ $i->item_name }}</td><td>{{ $i->qty_unit }} {{ $i->unit_code }}</td><td>{{ $i->unit_price }}</td><td>{{ $i->line_total }}</td></tr>@endforeach
</table><p>Grand Total: {{ $order->grand_total }}</p>
</body></html>
