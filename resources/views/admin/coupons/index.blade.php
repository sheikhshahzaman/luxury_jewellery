@extends('layouts.admin')

@section('title', 'Coupons')

@section('content')
<div class="adm-toolbar">
    <form method="GET" action="{{ route('admin.coupons.index') }}">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search code…">
        <select name="status" onchange="this.form.submit()">
            <option value="">Any status</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="expired" @selected(request('status') === 'expired')>Expired</option>
            <option value="off" @selected(request('status') === 'off')>Switched off</option>
        </select>
        <button type="submit" class="btn-sm ghost">Filter</button>
    </form>
    <a href="{{ route('admin.coupons.create') }}" class="btn-sm">+ New coupon</a>
</div>

<div class="adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th>Code</th><th>Discount</th><th>Rules</th><th>Usage</th><th>Window</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        </thead>
        <tbody>
            @forelse ($coupons as $coupon)
                <tr>
                    <td><a class="row-link num" href="{{ route('admin.coupons.edit', $coupon) }}">{{ $coupon->code }}</a></td>
                    <td>{{ $coupon->summary }}</td>
                    <td class="muted" style="font-size:12.5px">
                        {{ $coupon->min_order ? 'Min '.price_format($coupon->min_order) : 'No minimum' }}
                        @if ($coupon->per_user_limit)<br>{{ $coupon->per_user_limit }} per customer @endif
                        @if ($coupon->isRestricted())<br>{{ count((array) $coupon->category_ids) }} categories, {{ count((array) $coupon->product_ids) }} products @endif
                    </td>
                    <td class="muted">{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
                    <td class="muted">
                        {{ $coupon->starts_at?->format('M j, Y') ?? '∞' }} → {{ $coupon->expires_at?->format('M j, Y') ?? '∞' }}
                    </td>
                    <td>
                        @php $expired = $coupon->expires_at && $coupon->expires_at->isPast(); @endphp
                        <span class="badge {{ $coupon->is_active && ! $expired ? 'b-verified' : 'b-cancelled' }}">
                            {{ $expired ? 'Expired' : ($coupon->is_active ? 'Active' : 'Off') }}
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn-sm ghost">Edit</a>
                            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm({{ Js::from('Delete coupon '.$coupon->code.'?') }})">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-sm danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="adm-empty"><span class="gem">✦</span>No coupons yet.</div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:20px">{{ $coupons->links('partials.pager') }}</div>
@endsection
