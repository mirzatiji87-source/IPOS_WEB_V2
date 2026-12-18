<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif} .label{border:1px solid #333;padding:12px;width:300px} .code{font-size:22px;letter-spacing:2px}</style></head><body>
<div class="label"><div>{{ $item->name }}</div><div class="code">{{ $item->barcode ?: $item->code }}</div><div>{{ $item->code }}</div></div>
</body></html>
