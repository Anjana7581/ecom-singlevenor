<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Services\EmailService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::withCount('items')
            ->with(['items.variant'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('order_number', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
            ))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pages.admin.orders.index', [
            'title' => 'Orders',
            'orders' => $orders,
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'items.variant']);

        return view('pages.admin.orders.show', [
            'title' => 'Order ' . $order->order_number,
            'order' => $order,
        ]);
    }

    public function update(
        Request $request,
        Order $order,
        StockService $stock,
        EmailService $emails
    ) {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
        ]);

        if ($order->status === 'cancelled') {
            return back()->with(
                'error',
                'A cancelled order cannot be changed.'
            );
        }

        $oldStatus = $order->status;
        $newStatus = $data['status'];

        // No work if the status has not changed.
        if ($oldStatus === $newStatus) {
            return back()->with('success', 'Order status is unchanged.');
        }

        // Cancel order and restore stock.
        if ($newStatus === 'cancelled') {
            DB::transaction(function () use ($order, $stock) {
                if (
                    $order->payment_method === 'cod' ||
                    $order->payment_status === 'paid'
                ) {
                    $stock->restore($order->items()->get());
                }

                $order->update([
                    'status' => 'cancelled',
                ]);
            });

            // Send email only after the transaction succeeds.
            $order->refresh();
            $emails->orderStatus($order, $oldStatus);

            AdminNotification::notifyAdmin(
                'order_cancelled',
                'Order ' . $order->order_number . ' Cancelled',
                'Order cancelled by admin. Stock restored.',
                '/admin/orders/' . $order->id
            );

            return back()->with(
                'success',
                'Order cancelled and stock restored.'
            );
        }

        // Update normal order status.
        $order->update([
            'status' => $newStatus,
        ]);

        $order->refresh();

        // Send customer email after successful update.
        $emails->orderStatus($order, $oldStatus);

        // Existing admin notifications.
        if ($newStatus === 'shipped') {
            AdminNotification::notifyAdmin(
                'order_shipped',
                'Order ' . $order->order_number . ' Shipped',
                'Order marked as shipped.',
                '/admin/orders/' . $order->id
            );
        }

        if ($newStatus === 'delivered') {
            AdminNotification::notifyAdmin(
                'order_delivered',
                'Order ' . $order->order_number . ' Delivered',
                'Order marked as delivered.',
                '/admin/orders/' . $order->id
            );
        }

        return back()->with('success', 'Order status updated.');
    }

    public function invoice(Order $order)
    {
        $order->load(['items.product', 'items.variant']);

        return view(
            'pages.admin.orders.invoice',
            compact('order')
        );
    }

    public function label(Order $order)
    {
        $order->load(['items.product', 'items.variant']);

        return view(
            'pages.admin.orders.label',
            compact('order')
        );
    }

    public function destroy(Order $order)
    {
        if ($order->status !== 'cancelled') {
            return back()->with(
                'error',
                'Only cancelled orders can be deleted. Cancel the order first.'
            );
        }

        $order->delete();

        return redirect()
            ->route('admin.orders.index')
            ->with('success', 'Order deleted.');
    }
}
