<?php

namespace App\Http\Controllers\Store;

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
    public function show(CartService $cart)
    {
        $items = $cart->items();
        if ($items->isEmpty()) {
            return redirect()->route('store.cart')->with('error', 'Your cart is empty.');
        }

        // Saved addresses for logged-in user — default first
        $savedAddresses = auth()->check()
            ? auth()->user()->addresses()->orderByDesc('is_default')->latest()->get()
            : collect();

        $defaultAddress = $savedAddresses->firstWhere('is_default', true) ?? $savedAddresses->first();

        return view('store.checkout', [
            'items' => $items,
            'savedAddresses' => $savedAddresses,
            'defaultAddress' => $defaultAddress,
            'onlinePercent' => (float) config('store.online_discount_percent'),
        ] + $cart->totals($items));
    }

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
            'saved_address_id' => ['nullable', 'integer'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'pincode.digits' => 'Pincode must be 6 digits.',
        ]);

        if ($data['payment_method'] === 'razorpay' && (! config('services.razorpay.key_id') || ! config('services.razorpay.key_secret'))) {
            return back()->withInput()->withErrors(['payment_method' => 'Online payment is not configured yet. Please choose Cash on Delivery or contact the store.']);
        }

        $order = DB::transaction(function () use ($data, $cart, $stock) {
            $items = $cart->items();
            if ($items->isEmpty()) return null;

            // Lock the stock rows and re-check stock now (variant stock for variant products)
            $products = Product::whereIn('id', $items->pluck('product.id')->unique()->all())->lockForUpdate()->get()->keyBy('id');
            $variants = ProductVariant::whereIn('id', $items->pluck('variant_id')->filter()->unique()->all())->lockForUpdate()->get()->keyBy('id');

            foreach ($items->groupBy(fn ($i) => $i->variant_id ? 'v' . $i->variant_id : 'p' . $i->product->id) as $pool => $rows) {
                $need = $rows->sum('qty');
                $have = $rows->first()->variant_id
                    ? (int) ($variants->get($rows->first()->variant_id)?->stock ?? 0)
                    : (int) ($products->get($rows->first()->product->id)?->stock ?? 0);

                if ($have < $need) {
                    throw ValidationException::withMessages(['cart' => 'A product or colour in your cart no longer has enough stock. Please update your cart.']);
                }
            }

            // totals depend on the payment method: online payment gets the discount
            $totals = $cart->totals($items, $data['payment_method']);

            // Don't try to save save_address / saved_address_id into orders table
            $orderData = collect($data)->except(['payment_method', 'save_address', 'saved_address_id'])->all();

            $order = Order::create($orderData + $totals + [
                'order_number' => $this->makeNumber(),
                'user_id' => auth()->id(),
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'status' => 'pending',
            ]);

            // Save every line WITH its variant (a snapshot), so the order always shows
            // exactly what the customer picked, even if the product is edited later.
            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product->id,
                    'name' => $item->product->name,
                    'sku' => $item->product->sku,
                    'color' => $item->color,                    // old column, kept in sync for old screens
                    'variant_id' => $item->variant_id,
                    'variant_name' => $item->variant_name ?? $item->color,
                    'variant_image' => $item->variant_image,   // storage path of the variant photo
                    'unit' => $item->product->unit_label,
                    'price' => $item->product->final_price,
                    'qty' => $item->qty,
                    'line_total' => $item->line_total,
                ]);
            }

            // COD orders reserve stock immediately. Online orders deduct only after verified payment.
            if ($data['payment_method'] === 'cod') {
                $stock->deduct($order->items()->get());
            }

            return $order;
        });

        if (! $order) return redirect()->route('store.cart')->with('error', 'Your cart is empty.');

        // Save address to My Account — if ticked, or if user has no saved address yet
        if (auth()->check()) {
            $user = auth()->user();
            $shouldSave = !empty($data['save_address']) || !$user->addresses()->exists();
            if ($shouldSave) {
                $exists = $user->addresses()->where([
                    ['name', $data['name']],
                    ['phone', $data['phone']],
                    ['address', $data['address']],
                    ['pincode', $data['pincode']],
                ])->exists();
                if (!$exists) {
                    $isFirst = !$user->addresses()->exists();
                    if ($isFirst) $user->addresses()->update(['is_default' => false]);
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
        }

        if ($order->payment_method === 'cod') {
            AdminNotification::notifyAdmin(
                'order_placed',
                'New Order ' . $order->order_number,
                'COD order of Rs.' . number_format($order->total) . ' by ' . $order->name,
                '/admin/orders/' . $order->id
            );

            $cart->clear();
            session(['last_order' => $order->order_number]);
            return redirect()->route('store.order.success', $order->order_number);
        }

        try {
            $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()->asJson()->timeout(20)->post('https://api.razorpay.com/v1/orders', [
                    'amount' => (int) round(((float) $order->total) * 100),
                    'currency' => 'INR',
                    'receipt' => $order->order_number,
                    'notes' => ['store_order_number' => $order->order_number],
                ]);

            if (! $response->successful() || ! $response->json('id')) {
                throw new \RuntimeException('Razorpay could not create a payment order.');
            }
            $order->update(['razorpay_order_id' => $response->json('id')]);
            session(['pending_payment_order' => $order->order_number]);
            return view('store.razorpay', ['order' => $order->fresh(), 'razorpayKey' => config('services.razorpay.key_id')]);
        } catch (Throwable $e) {
            report($e);
            $order->items()->delete();
            $order->delete();
            return redirect()->route('store.checkout')->withInput()->with('error', 'Unable to start online payment. Please try again or choose Cash on Delivery.');
        }
    }

    public function verifyPayment(Request $request, CartService $cart, StockService $stock)
    {
        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);

        $number = session('pending_payment_order');
        $order = Order::with('items')->where('order_number', $number)->where('payment_method', 'razorpay')->firstOrFail();
        abort_unless(hash_equals((string) $order->razorpay_order_id, $data['razorpay_order_id']), 403);

        $expected = hash_hmac('sha256', $order->razorpay_order_id.'|'.$data['razorpay_payment_id'], config('services.razorpay.key_secret'));
        if (! hash_equals($expected, $data['razorpay_signature'])) {
            return response()->json(['message' => 'Payment verification failed. No order confirmation was made.'], 422);
        }

        $paymentResponse = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->timeout(20)->get('https://api.razorpay.com/v1/payments/'.$data['razorpay_payment_id']);
        if (! $paymentResponse->successful()) return response()->json(['message' => 'Could not confirm payment with Razorpay. Please contact the store before retrying.'], 503);

        $payment = $paymentResponse->json();
        if (($payment['order_id'] ?? null) !== $order->razorpay_order_id || (int) ($payment['amount'] ?? 0) !== (int) round(((float) $order->total) * 100) || ($payment['currency'] ?? null) !== 'INR') {
            return response()->json(['message' => 'Payment details do not match this order.'], 422);
        }

        if (($payment['status'] ?? null) === 'authorized') {
            $capture = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()->asJson()->timeout(20)->post('https://api.razorpay.com/v1/payments/'.$data['razorpay_payment_id'].'/capture', [
                    'amount' => (int) round(((float) $order->total) * 100), 'currency' => 'INR',
                ]);
            if (! $capture->successful() || $capture->json('status') !== 'captured') {
                return response()->json(['message' => 'Payment is authorised but not yet captured. Please contact the store for confirmation.'], 409);
            }
            $payment = $capture->json();
        }
        if (($payment['status'] ?? null) !== 'captured') {
            return response()->json(['message' => 'Razorpay has not marked this payment as captured.'], 422);
        }

        $wasAlreadyPaid = $order->payment_status === 'paid';

        DB::transaction(function () use ($order, $data, $stock) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_status === 'paid') return;
            $lines = $locked->items()->get();
            $stock->deduct($lines, 'Payment was received, but stock needs manual review. Please contact the store.', 'stock');
            $locked->update(['payment_status' => 'paid', 'razorpay_payment_id' => $data['razorpay_payment_id'], 'status' => 'confirmed']);
        });

        if (! $wasAlreadyPaid) {
            AdminNotification::notifyAdmin(
                'order_placed',
                'New Order ' . $order->order_number,
                'Online order of Rs.' . number_format($order->total) . ($order->discount > 0 ? ' (after Rs.' . number_format($order->discount) . ' online discount)' : '') . ' by ' . $order->name,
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
        session(['last_order' => $order->order_number]);
        return response()->json(['redirect' => route('store.order.success', $order->order_number)]);
    }

    public function success(string $number)
    {
        abort_unless(session('last_order') === $number, 404);
        $order = Order::with(['items.product', 'items.variant'])->where('order_number', $number)->firstOrFail();
        return view('store.order-success', ['order' => $order]);
    }

    private function makeNumber(): string
    {
        do {
            $number = config('store.order_prefix', 'ORD').'-'.now()->format('ymd').'-'.random_int(1000, 9999);
        } while (Order::where('order_number', $number)->exists());
        return $number;
    }
}