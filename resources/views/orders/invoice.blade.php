<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $order->order_number }} — {{ setting('store_name', 'LAX Jewellers') }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#efe9dc;font-family:'Jost',Arial,sans-serif;color:#1E2921;font-size:14px;line-height:1.55}
        .bar{max-width:860px;margin:18px auto 0;display:flex;justify-content:space-between;gap:12px;padding:0 4px}
        .bar a,.bar button{font:inherit;font-size:13px;padding:9px 18px;border-radius:8px;border:1px solid #1E2921;background:#1E2921;color:#F3EFE7;cursor:pointer;text-decoration:none}
        .bar a.ghost{background:transparent;color:#1E2921}
        .sheet{max-width:860px;margin:14px auto 40px;background:#fff;padding:44px 48px;border-radius:6px;box-shadow:0 20px 50px -30px rgba(30,41,33,.45)}
        .head{display:flex;justify-content:space-between;gap:24px;border-bottom:2px solid #C3A572;padding-bottom:20px;margin-bottom:24px}
        .brand{font:400 26px Georgia,serif;letter-spacing:.14em;text-transform:uppercase}
        .brand small{display:block;font:400 12px Arial,sans-serif;letter-spacing:.06em;text-transform:none;color:#5C6B60;margin-top:6px}
        h1{font:400 22px Georgia,serif;margin:0;text-align:right;letter-spacing:.12em;text-transform:uppercase;color:#8a6a2c}
        .meta{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px}
        .meta h3{margin:0 0 6px;font:500 11px Arial,sans-serif;letter-spacing:.2em;text-transform:uppercase;color:#8a6a2c}
        table{width:100%;border-collapse:collapse}
        th{font:500 11px Arial,sans-serif;letter-spacing:.14em;text-transform:uppercase;text-align:left;color:#5C6B60;padding:8px 6px;border-bottom:1px solid #ddd}
        td{padding:10px 6px;border-bottom:1px solid #eee;vertical-align:top}
        .r{text-align:right}
        .opt{display:block;font-size:12px;color:#5C6B60}
        .tot td{border:0;padding:5px 6px}
        .tot .grand td{border-top:2px solid #1E2921;font-size:17px;padding-top:10px}
        .note{margin-top:26px;font-size:12.5px;color:#5C6B60;border-top:1px solid #eee;padding-top:14px}
        @media print{body{background:#fff}.bar{display:none}.sheet{box-shadow:none;margin:0;padding:0;max-width:none}}
        @media (max-width:640px){.sheet{padding:24px 18px}.meta{grid-template-columns:1fr}.head{flex-direction:column}h1{text-align:left}}
    </style>
</head>
<body>
    <div class="bar">
        <a class="ghost" href="{{ $admin ? route('admin.orders.show', $order) : route('account.orders.show', $order) }}">← Back to order</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>
    <div class="sheet">
        <div class="head">
            <div class="brand">{{ setting('store_name', 'LAX Jewellers') }}
                <small>{{ setting('contact_address') }}<br>{{ setting('contact_phone') }} · {{ setting('contact_email') }}</small>
            </div>
            <div>
                <h1>Invoice</h1>
                <div style="text-align:right;margin-top:8px">
                    <b>{{ $order->order_number }}</b><br>
                    {{ $order->created_at->format('F j, Y') }}
                </div>
            </div>
        </div>

        <div class="meta">
            <div>
                <h3>{{ $order->isPickup() ? 'Customer / pickup from shop' : 'Bill / ship to' }}</h3>
                {{ $order->ship_name }}<br>
                @if ($order->isPickup())
                    Collect from: {{ $order->ship_address }}<br>
                @else
                    {{ $order->ship_address }}<br>
                    {{ collect([$order->ship_city, $order->ship_state, $order->ship_postal])->filter()->implode(', ') }}<br>
                    {{ $order->ship_country }}<br>
                @endif
                {{ $order->ship_phone }}
                @if ($order->user)<br>{{ $order->user->email }}@endif
            </div>
            <div>
                <h3>Order details</h3>
                Status: {{ $order->status_label }}<br>
                Payment: {{ $order->payment_method_label }} — {{ $order->payment_status_label }}<br>
                @if ($order->courier_name)Courier: {{ $order->courier_name }}<br>@endif
                @if ($order->tracking_number)Tracking: {{ $order->tracking_number }}<br>@endif
                @if ($order->coupon_code)Coupon: {{ $order->coupon_code }}<br>@endif
            </div>
        </div>

        <table>
            <thead><tr><th>Item</th><th class="r">Price</th><th class="r">Qty</th><th class="r">Total</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}
                            @if ($item->option_lines)@foreach ($item->option_lines as $opt)<span class="opt">{{ $opt }}</span>@endforeach @endif
                        </td>
                        <td class="r">{{ price_format($item->price) }}</td>
                        <td class="r">{{ $item->quantity }}</td>
                        <td class="r">{{ price_format($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="tot" style="margin-top:14px;max-width:360px;margin-left:auto">
            <tr><td>Subtotal</td><td class="r">{{ price_format($order->subtotal) }}</td></tr>
            @if ($order->discount > 0)<tr><td>Discount @if($order->coupon_code)({{ $order->coupon_code }})@endif</td><td class="r">−{{ price_format($order->discount) }}</td></tr>@endif
            @foreach ($order->offers ?? [] as $offer)<tr><td>{{ $offer['label'] }}</td><td class="r">−{{ price_format($offer['amount']) }}</td></tr>@endforeach
            @if ($order->packaging_fee > 0)<tr><td>Packaging charge (bars)</td><td class="r">{{ price_format($order->packaging_fee) }}</td></tr>@endif
            @if ($order->packaging_discount > 0)<tr><td>Packaging offer</td><td class="r">−{{ price_format($order->packaging_discount) }}</td></tr>@endif
            <tr><td>Shipping</td><td class="r">{{ $order->shipping_fee > 0 ? price_format($order->shipping_fee) : 'Free' }}</td></tr>
            @if ($order->tax > 0)<tr><td>Tax</td><td class="r">{{ price_format($order->tax) }}</td></tr>@endif
            @if ($order->payment_fee > 0)<tr><td>Cash on delivery fee</td><td class="r">{{ price_format($order->payment_fee) }}</td></tr>@endif
            <tr class="grand"><td><b>Total</b></td><td class="r"><b>{{ price_format($order->total) }}</b></td></tr>
        </table>

        <div class="note">Thank you for shopping with {{ setting('store_name', 'LAX Jewellers') }}. This invoice was generated from your order and is valid without a signature.</div>
    </div>
</body>
</html>