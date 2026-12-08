<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class CheckoutController extends Controller
{
    public function place(Request $request, CartService $cart, StockService $stock)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'post_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'digits:6'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,razorpay'],
            'save_address' => ['nullable', 'boolean'],
        ]);

        if ($data['payment_method'] === 'razorpay' &&
            (!config('services.razorpay.key_id') || !config('services.razorpay.key_secret'))) {
            return response()->json([
                'message' => 'Online payment is not configured. Please choose Cash on Delivery.',
            ], 422);
        }

        $order = DB::transaction(function () use ($data, $request, $cart, $stock) {
            $items = $cart->items();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            // Lock products and variants before checking stock.
            $products = Product::whereIn(
                'id',
                $items->pluck('product.id')->unique()->all()
            )->lockForUpdate()->get()->keyBy('id');

            $variants = ProductVariant::whereIn(
                'id',
                $items->pluck('variant_id')->filter()->unique()->all()
            )->lockForUpdate()->get()->keyBy('id');

            foreach ($items->groupBy(
                fn ($item) => $item->variant_id
                    ? 'v' . $item->variant_id
                    : 'p' . $item->product->id
            ) as $rows) {
                $first = $rows->first();
                $required = (int) $rows->sum('qty');

                $available = $first->variant_id
                    ? (int) ($variants->get($first->variant_id)?->stock ?? 0)
                    : (int) ($products->get($first->product->id)?->stock ?? 0);

                if ($available < $required) {
                    throw ValidationException::withMessages([
                        'cart' => 'A product in your cart does not have enough stock. Please update your cart.',
                    ]);
                }
            }

            $totals = $cart->totals($items, $data['payment_method']);

            $order = Order::create([
                'order_number' => $this->makeNumber(),
                'user_id' => $request->user()?->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'post_name' => $data['post_name'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'notes' => $data['notes'] ?? null,
                ...$totals,
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product->id,
                    'name' => $item->product->name,
                    'sku' => $item->product->sku,
                    'color' => $item->color,
                    'variant_id' => $item->variant_id,
                    'variant_name' => $item->variant_name ?? $item->color,
                    'variant_image' => $item->variant_image,
                    'unit' => $item->product->unit_label,
                    'price' => $item->product->final_price,
                    'qty' => $item->qty,
                    'line_total' => $item->line_total,
                ]);
            }

            // COD stock is deducted immediately.
            // Online stock is deducted only after verified payment.
            if ($data['payment_method'] === 'cod') {
                $stock->deduct($order->items()->get());
            }

            return $order;
        });

        // Save address for logged-in customers when requested.
        if ($request->user() && !empty($data['save_address'])) {
            $user = $request->user();

            $exists = $user->addresses()->where([
                ['name', $data['name']],
                ['phone', $data['phone']],
                ['address', $data['address']],
                ['pincode', $data['pincode']],
            ])->exists();

            if (!$exists) {
                $isFirst = !$user->addresses()->exists();

                $user->addresses()->create([
                    'label' => 'Home',
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'post_name' => $data['post_name'],
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'pincode' => $data['pincode'],
                    'is_default' => $isFirst,
                ]);
            }
        }

        if ($order->payment_method === 'cod') {
            AdminNotification::notifyAdmin(
                'order_placed',
                'New Order ' . $order->order_number,
                'COD order of Rs.' . number_format($order->total) . ' by ' . $order->name,
                '/admin/orders/' . $order->id
            );

            $cart->clear();

            return response()->json([
                'message' => 'Your order has been placed successfully.',
                'payment_required' => false,
                'data' => [
                    'order_number' => $order->order_number,
                    'total' => $order->total,
                    'status' => $order->status,
                ],
            ], 201);
        }

        // Create the Razorpay payment order.
        try {
            $response = Http::withBasicAuth(
                config('services.razorpay.key_id'),
                config('services.razorpay.key_secret')
            )->acceptJson()->asJson()->timeout(20)->post(
                'https://api.razorpay.com/v1/orders',
                [
                    'amount' => (int) round(((float) $order->total) * 100),
                    'currency' => 'INR',
                    'receipt' => $order->order_number,
                    'notes' => [
                        'store_order_number' => $order->order_number,
                    ],
                ]
            );

            if (!$response->successful() || !$response->json('id')) {
                throw new \RuntimeException('Razorpay could not create a payment order.');
            }

            $order->update([
                'razorpay_order_id' => $response->json('id'),
            ]);

            session(['pending_payment_order' => $order->order_number]);

            return response()->json([
                'message' => 'Payment order created.',
                'payment_required' => true,
                'key' => config('services.razorpay.key_id'),
                'razorpay_order_id' => $response->json('id'),
                'amount' => (int) round(((float) $order->total) * 100),
                'currency' => 'INR',
                'data' => [
                    'order_number' => $order->order_number,
                    'total' => $order->total,
                ],
            ], 201);
        } catch (Throwable $e) {
            report($e);

            $order->items()->delete();
            $order->delete();

            return response()->json([
                'message' => 'Unable to start online payment. Please try again or choose Cash on Delivery.',
            ], 503);
        }
    }

    public function verifyPayment(
        Request $request,
        CartService $cart,
        StockService $stock
    ) {
        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);

        $number = session('pending_payment_order');

        $order = Order::with('items')
            ->where('order_number', $number)
            ->where('payment_method', 'razorpay')
            ->firstOrFail();

        abort_unless(
            hash_equals((string) $order->razorpay_order_id, $data['razorpay_order_id']),
            403
        );

        $expected = hash_hmac(
            'sha256',
            $order->razorpay_order_id . '|' . $data['razorpay_payment_id'],
            config('services.razorpay.key_secret')
        );

        if (!hash_equals($expected, $data['razorpay_signature'])) {
            return response()->json([
                'message' => 'Payment verification failed.',
            ], 422);
        }

        // Confirm the payment directly with Razorpay.
        $paymentResponse = Http::withBasicAuth(
            config('services.razorpay.key_id'),
            config('services.razorpay.key_secret')
        )->acceptJson()->timeout(20)->get(
            'https://api.razorpay.com/v1/payments/' . $data['razorpay_payment_id']
        );

        if (!$paymentResponse->successful()) {
            return response()->json([
                'message' => 'Could not confirm payment with Razorpay.',
            ], 503);
        }

        $payment = $paymentResponse->json();

        if (
            ($payment['order_id'] ?? null) !== $order->razorpay_order_id ||
            (int) ($payment['amount'] ?? 0) !== (int) round(((float) $order->total) * 100) ||
            ($payment['currency'] ?? null) !== 'INR'
        ) {
            return response()->json([
                'message' => 'Payment details do not match this order.',
            ], 422);
        }

        if (($payment['status'] ?? null) === 'authorized') {
            $capture = Http::withBasicAuth(
                config('services.razorpay.key_id'),
                config('services.razorpay.key_secret')
            )->acceptJson()->asJson()->timeout(20)->post(
                'https://api.razorpay.com/v1/payments/' . $data['razorpay_payment_id'] . '/capture',
                [
                    'amount' => (int) round(((float) $order->total) * 100),
                    'currency' => 'INR',
                ]
            );

            if (!$capture->successful() || $capture->json('status') !== 'captured') {
                return response()->json([
                    'message' => 'Payment is authorised but not yet captured. Please contact the store.',
                ], 409);
            }

            $payment = $capture->json();
        }

        if (($payment['status'] ?? null) !== 'captured') {
            return response()->json([
                'message' => 'Razorpay has not marked this payment as captured.',
            ], 422);
        }

        $wasAlreadyPaid = $order->payment_status === 'paid';

        DB::transaction(function () use ($order, $data, $stock) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status === 'paid') {
                return;
            }

            $stock->deduct(
                $locked->items()->get(),
                'Payment was received, but stock needs manual review. Please contact the store.',
                'stock'
            );

            $locked->update([
                'payment_status' => 'paid',
                'razorpay_payment_id' => $data['razorpay_payment_id'],
                'status' => 'confirmed',
            ]);
        });

        if (!$wasAlreadyPaid) {
            AdminNotification::notifyAdmin(
                'order_placed',
                'New Order ' . $order->order_number,
                'Online order of Rs.' . number_format($order->total) . ' by ' . $order->name,
                '/admin/orders/' . $order->id
            );

            AdminNotification::notifyAdmin(
                'payment',
                'Payment Received — ' . $order->order_number,
                'Rs.' . number_format($order->total) . ' received via Razorpay',
                '/admin/orders/' . $order->id
            );
        }

        $cart->clear();
        session()->forget('pending_payment_order');

        return response()->json([
            'message' => 'Payment verified and order confirmed.',
            'data' => [
                'order_number' => $order->order_number,
                'total' => $order->total,
                'status' => 'confirmed',
            ],
        ]);
    }

    private function makeNumber(): string
    {
        do {
            $number = config('store.order_prefix', 'ORD') . '-' .
                now()->format('ymd') . '-' . random_int(1000, 9999);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
