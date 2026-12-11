<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflow;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $this->filtered($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    /** Orders matching the search and filters in the request (also used by the CSV export). */
    protected function filtered(Request $request)
    {
        return Order::with('user')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('payment'), fn ($q, $p) => $q->where('payment_status', $p))
            ->when($request->query('method'), fn ($q, $m) => $q->where('payment_method', $m))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('order_number', 'like', "%{$term}%")
                        ->orWhere('ship_name', 'like', "%{$term}%")
                        ->orWhere('ship_phone', 'like', "%{$term}%")
                        ->orWhere('payment_reference', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"));
                });
            });
    }

    /** CSV of the filtered orders, for accounts or a courier. */
    public function export(Request $request): StreamedResponse
    {
        $orders = $this->filtered($request)->latest()->limit(5000)->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Placed', 'Status', 'Payment status', 'Payment method', 'Customer', 'Phone', 'City', 'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total', 'Coupon', 'Courier', 'Tracking']);
            foreach ($orders as $o) {
                fputcsv($out, [$o->order_number, $o->created_at->format('Y-m-d H:i'), $o->status, $o->payment_status, $o->payment_method, $o->ship_name, $o->ship_phone, $o->ship_city,
                    $o->subtotal, $o->discount + $o->offer_discount, $o->shipping_fee, $o->tax, $o->total, $o->coupon_code, $o->courier_name, $o->tracking_number]);
            }
            fclose($out);
        }, 'lax-orders-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** A printable invoice (use the browser's Print / Save as PDF). */
    public function invoice(Order $order): View
    {
        $order->load(['items.product', 'user']);

        return view('orders.invoice', ['order' => $order, 'admin' => true]);
    }

    public function show(Order $order): View
    {
        $order->load(['items.product', 'user', 'bankAccount', 'history.user']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
            'estimated_delivery' => ['nullable', 'date'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $order = $workflow->changeStatus($order, $data['status']);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Empty inputs clear the fields (each change is written to the order timeline).
        $order = $workflow->updateShipping($order, [
            'courier_name' => $data['courier_name'] ?? '',
            'tracking_number' => $data['tracking_number'] ?? '',
            'tracking_url' => $data['tracking_url'] ?? '',
            'estimated_delivery' => $data['estimated_delivery'] ?? '',
            'admin_note' => $data['admin_note'] ?? '',
        ]);

        return back()->with('success', 'Order updated to "'.ucfirst($order->status).'".');
    }

    /** Set the payment status and method by hand. */
    public function updatePayment(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'payment_status' => ['required', 'in:'.implode(',', Order::PAYMENT_STATUSES)],
            'payment_method' => ['required', 'in:'.implode(',', array_keys(Order::PAYMENT_METHODS))],
            'payment_note' => ['nullable', 'string', 'max:1000', 'required_if:payment_status,rejected'],
        ], ['payment_note.required_if' => 'Please give the customer a reason for the rejection.']);

        try {
            $workflow->setPayment($order, $data['payment_status'], $data['payment_method'], $data['payment_note'] ?? null);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment details updated.');
    }

    public function verifyPayment(Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        try {
            $order = $workflow->verifyPayment($order);
        } catch (DomainException $e) {
            return back()->with('info', $e->getMessage());
        }

        return back()->with('success', $order->isCod()
            ? 'Cash marked as collected.'
            : 'Payment verified — order moved to '.$order->status.'.');
    }

    public function rejectPayment(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'payment_note' => ['required', 'string', 'max:1000'],
        ], [
            'payment_note.required' => 'Please give the customer a reason for the rejection.',
        ]);

        try {
            $workflow->rejectPayment($order, $data['payment_note']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment rejected — the customer can resubmit a screenshot.');
    }
}
