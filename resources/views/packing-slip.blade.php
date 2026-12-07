@php
    $orderNo = order_number((int) $order->id);
    $ordCur = (string) ($order->currency_code ?: 'USD');
    $ordRate = $order->exchange_rate > 0 ? (float) $order->exchange_rate : null;
    $paymentLabel = (string) config("shop.payment.{$order->payment}.label", ucfirst((string) $order->payment));
    $deliveryLabel = (string) config("shop.shipping.{$order->delivery}.label", ucfirst((string) $order->delivery));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Packing Slip {{ $orderNo }} | Blush and Bloom</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #2a0e22; margin: 0; padding: 2rem; background: #fff5f3; }
        .slip { max-width: 720px; margin: 0 auto; background: #fff; padding: 2.25rem; border-radius: 12px; border: 1px solid rgba(42,14,34,.14); }
        .head { display: flex; justify-content: space-between; align-items: start; border-bottom: 2px solid #2a0e22; padding-bottom: 1.25rem; margin-bottom: 1.5rem; }
        h1 { margin: 0; font-size: 1.75rem; }
        .muted { color: rgba(42,14,34,.68); font-size: .92rem; }
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.75rem; }
        h2 { font-size: .85rem; text-transform: uppercase; letter-spacing: .06em; color: #8f1747; margin: 0 0 .5rem; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; }
        th, td { text-align: left; padding: .65rem .5rem; border-bottom: 1px solid rgba(42,14,34,.12); }
        th:last-child, td:last-child, th:nth-child(2), td:nth-child(2) { text-align: right; }
        .totals { max-width: 260px; margin-left: auto; display: grid; gap: .35rem; }
        .totals div { display: flex; justify-content: space-between; }
        .totals .grand { font-weight: 700; font-size: 1.15rem; padding-top: .5rem; border-top: 2px solid #2a0e22; margin-top: .25rem; }
        .actions { max-width: 720px; margin: 0 auto 1rem; display: flex; gap: .75rem; justify-content: flex-end; }
        .btn { padding: .55rem 1.1rem; border-radius: 999px; border: 1.5px solid #2a0e22; background: #2a0e22; color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; font-size: .92rem; }
        .btn--ghost { background: transparent; color: #2a0e22; }
        @media print { body { background: #fff; padding: 0; } .slip { border: 0; padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
<div class="actions">
    <a class="btn btn--ghost" href="{{ route('admin.index') }}#orders">Back to Admin</a>
    <button class="btn" type="button" onclick="window.print()">Print packing slip</button>
</div>
<article class="slip">
    <header class="head">
        <div>
            <h1>{{ (string) config('shop.brand', 'Blush and Bloom') }}</h1>
            <p class="muted">{{ (string) config('shop.email') }}</p>
        </div>
        <div style="text-align:right">
            <strong>Packing Slip</strong><br>
            <span style="font-size:1.25rem;font-weight:700">{{ $orderNo }}</span><br>
            <span class="muted">{{ $order->created_at?->format('Y-m-d H:i:s') }} UTC</span>
        </div>
    </header>

    <div class="cols">
        <div>
            <h2>Ship To</h2>
            <p style="margin:0;line-height:1.5">
                <strong>{{ $order->customer_name }}</strong><br>
                {{ $order->address }}<br>
                {{ $order->city }}{{ $order->postcode !== '' ? ', ' . $order->postcode : '' }}<br>
                {{ $order->country }}<br>
                @if ($order->phone !== ''){{ $order->phone }}<br>@endif
                {{ $order->customer_email }}
            </p>
        </div>
        <div>
            <h2>Order Details</h2>
            <p style="margin:0;line-height:1.5">
                Status: <strong>{{ ucfirst($order->status->value) }}</strong><br>
                Delivery: {{ $deliveryLabel }}<br>
                Payment: {{ $paymentLabel }}<br>
                @if (! empty($order->tracking_carrier))Courier: {{ $order->tracking_carrier }}<br>@endif
                @if (! empty($order->tracking_number))Tracking: <code>{{ $order->tracking_number }}</code>@endif
            </p>
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Line Total</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product?->name ?? 'Product' }}</td>
                    <td>{{ (int) $item->quantity }}</td>
                    <td>{{ money((int) $item->unit_price_cents, $ordCur, $ordRate) }}</td>
                    <td>{{ money((int) $item->unit_price_cents * (int) $item->quantity, $ordCur, $ordRate) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span>{{ money((int) $order->subtotal_cents, $ordCur, $ordRate) }}</span></div>
        <div><span>Shipping</span><span>{{ (int) $order->shipping_cents === 0 ? 'Free' : money((int) $order->shipping_cents, $ordCur, $ordRate) }}</span></div>
        <div class="grand"><span>Total</span><span>{{ money((int) $order->total_cents, $ordCur, $ordRate) }}</span></div>
    </div>

    @if ($order->notes !== '')
        <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid rgba(42,14,34,.12)">
            <h2>Delivery Note</h2>
            <p style="margin:0">{{ $order->notes }}</p>
        </div>
    @endif

    <p class="muted" style="margin-top:2rem;text-align:center">Thank you for shopping with {{ (string) config('shop.brand', 'Blush and Bloom') }}. Track your order anytime at /track with {{ $orderNo }}.</p>
</article>
</body>
</html>
