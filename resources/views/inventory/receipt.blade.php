<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $sale->number }} · {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font: 13px/1.45 ui-monospace, 'SFMono-Regular', Menlo, Consolas, monospace; color: #111; background: #eef1f4; margin: 0; padding: 16px; }
        .paper { width: 80mm; max-width: 100%; margin: 0 auto; background: #fff; padding: 14px 12px; box-shadow: 0 1px 6px rgba(0,0,0,.15); }
        h1 { font-size: 16px; text-align: center; margin: 0 0 2px; }
        .c { text-align: center; } .muted { color: #555; } .r { text-align: right; }
        hr { border: 0; border-top: 1px dashed #888; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; } td { vertical-align: top; padding: 1px 0; }
        .tot td { font-weight: 700; font-size: 15px; padding-top: 3px; }
        .tag { display: inline-block; border: 1px solid #111; padding: 0 5px; font-size: 11px; margin-top: 4px; }
        .bar { max-width: 80mm; margin: 0 auto 10px; display: flex; gap: 8px; } .bar button { flex: 1; padding: 8px; font: inherit; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .paper { box-shadow: none; width: 100%; padding: 0; } .bar { display: none; } @page { margin: 4mm; } }
    </style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print receipt</button><button onclick="window.close()">Close</button></div>
<div class="paper">
    <h1>{{ config('app.name') }}</h1>
    <div class="c muted">Sales receipt</div>
    @if ($reprint)<div class="c"><span class="tag">REPRINT #{{ $sale->reprint_count }}</span></div>@endif
    <hr>
    <table>
        <tr><td>Receipt</td><td class="r"><b>{{ $sale->number }}</b></td></tr>
        <tr><td>Date</td><td class="r">{{ $sale->created_at->format('d M Y, H:i') }}</td></tr>
        <tr><td>Served by</td><td class="r">{{ $sale->seller?->name }}</td></tr>
        <tr><td>Customer</td><td class="r">{{ $sale->patient?->name ?? ($sale->customer_name ?: 'Walk-in customer') }}</td></tr>
        @if ($sale->patient)<tr><td>Patient no.</td><td class="r">{{ $sale->patient->mrn }}</td></tr>@endif
    </table>
    <hr>
    <table>
        @foreach ($sale->lines as $l)
            <tr><td colspan="2"><b>{{ $l->item_name }}</b></td></tr>
            <tr><td class="muted">{{ rtrim(rtrim(number_format($l->quantity, 2), '0'), '.') }} × {{ config('inventory.currency') }}{{ number_format($l->unit_price, 2) }}</td><td class="r">{{ config('inventory.currency') }}{{ number_format($l->total, 2) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ config('inventory.currency') }}{{ number_format($sale->subtotal, 2) }}</td></tr>
        @if ($sale->discount > 0)<tr><td>Discount</td><td class="r">−{{ config('inventory.currency') }}{{ number_format($sale->discount, 2) }}</td></tr>@endif
        <tr class="tot"><td>TOTAL</td><td class="r">{{ config('inventory.currency') }}{{ number_format($sale->total, 2) }}</td></tr>
    </table>
    <hr>
    <table>
        @foreach ($sale->payments as $p)
            <tr><td>{{ config('inventory.payment_methods')[$p->method] ?? ucfirst($p->method) }}@if ($p->reference) <span class="muted">({{ $p->reference }})</span>@endif</td><td class="r">{{ config('inventory.currency') }}{{ number_format($p->amount, 2) }}</td></tr>
        @endforeach
        @if ($sale->change_given > 0)<tr><td>Change given</td><td class="r">{{ config('inventory.currency') }}{{ number_format($sale->change_given, 2) }}</td></tr>@endif
    </table>
    @if ($sale->returns->isNotEmpty())
        <hr><div class="muted">Returned: {{ config('inventory.currency') }}{{ number_format($sale->returns->sum('refund_amount'), 2) }} refunded</div>
    @endif
    <hr>
    <div class="c muted">{{ config('inventory.receipt_footer') }}</div>
</div>
@unless ($reprint)<script>if (window.opener) window.addEventListener('load', () => setTimeout(() => window.print(), 300))</script>@endunless
</body>
</html>
