@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
<div class="adm-toolbar">
    <form method="GET" action="{{ route('admin.orders.index') }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Order #, customer, phone, transaction ID…">
        <select name="status" onchange="this.form.submit()">
            <option value="">Any status</option>
            @foreach (\App\Models\Order::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <select name="payment" onchange="this.form.submit()">
            <option value="">Any payment</option>
            <option value="submitted" @selected(request('payment') === 'submitted')>Awaiting verification</option>
            <option value="verified" @selected(request('payment') === 'verified')>Verified</option>
            <option value="rejected" @selected(request('payment') === 'rejected')>Rejected</option>
            <option value="unpaid" @selected(request('payment') === 'unpaid')>Cash on delivery — due</option>
        </select>
        <select name="method" onchange="this.form.submit()">
            <option value="">Any method</option>
            @foreach (\App\Models\Order::PAYMENT_METHODS as $value => $label)
                <option value="{{ $value }}" @selected(request('method') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" title="Placed from" aria-label="Placed from">
        <input type="date" name="to" value="{{ request('to') }}" title="Placed until" aria-label="Placed until">
        <button type="submit" class="btn-sm ghost">Filter</button>
        @if (request()->hasAny(['q', 'status', 'payment', 'method', 'from', 'to']))
            <a href="{{ route('admin.orders.index') }}" class="btn-sm ghost">Clear</a>
        @endif
    </form>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn-sm ghost">Export CSV</a>
        <a href="{{ route('admin.orders.index', ['payment' => 'submitted']) }}" class="btn-sm">Payments to verify</a>
    </div>
</div>

<div class="adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th>Order</th><th>Customer</th><th>Date</th><th>Payment</th><th>Status</th><th style="text-align:right">Total</th><th style="text-align:right">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a class="row-link num" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                    <td>
                        {{ $order->user?->name ?? $order->ship_name }}
                        <div class="muted">{{ $order->user?->email }}</div>
                    </td>
                    <td class="muted">{{ $order->created_at->format('M j, Y H:i') }}</td>
                    <td><span class="badge b-{{ $order->payment_status }}">{{ $order->payment_status_label }}</span><div class="muted" style="font-size:12px;margin-top:4px">{{ $order->payment_method_label }}</div></td>
                    <td><span class="badge b-{{ $order->status }}">{{ $order->status_label }}</span></td>
                    <td class="num" style="text-align:right">{{ price_format($order->total) }}</td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn-sm ghost">Manage</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="adm-empty"><span class="gem">✦</span>No orders match these filters.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:20px">{{ $orders->links('partials.pager') }}</div>
@endsection
