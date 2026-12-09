<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\WishlistItem;
use App\Models\UserAddress;
use App\Services\CartService;
use Illuminate\Http\Request;

class CustomerCommerceController extends Controller
{
    public function cart(CartService $cart)
    {
        $items = $cart->items();
        return response()->json(['data' => $items->map(fn ($i) => [
            'key' => $i->key, 'product_id' => $i->product->id,
            'variant_id' => $i->variant_id, 'variant_name' => $i->variant_name,
            'name' => $i->product->name, 'slug' => $i->product->slug,
            'image' => $i->image, 'unit_price' => $i->unit_price,
            'qty' => $i->qty, 'max' => $i->max, 'line_total' => $i->line_total,
        ])->values(), 'totals' => array_merge(
    $cart->totals($items),
    [
        'online_discount_percent' => (float) config('store.online_discount_percent'),
    ]
)]);
    }

    public function addToCart(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $product = Product::active()->with('variants')->findOrFail($data['product_id']);
        $variant = null;
        if ($product->variants->isNotEmpty()) {
            if (empty($data['variant_id'])) return response()->json(['message' => 'Please select a product variant.'], 422);
            $variant = $product->variants->firstWhere('id', (int) $data['variant_id']);
            if (! $variant) return response()->json(['message' => 'Invalid product variant.'], 422);
            $key = $product->id . '|v' . $variant->id;
            $available = (int) $variant->stock;
        } else {
            $key = $product->id . '|';
            $available = (int) $product->stock;
        }
        $cartData = session('cart', []);
        $newQty = (int) ($cartData[$key] ?? 0) + (int) $data['quantity'];
        if ($newQty > $available) return response()->json(['message' => 'Requested quantity exceeds available stock.'], 422);
        $cartData[$key] = $newQty;
        session(['cart' => $cartData]);
        return $this->cart($cart);
    }

    public function updateCart(Request $request, CartService $cart)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:100'], 'quantity' => ['required', 'integer', 'min:0', 'max:99']]);
        $cartData = session('cart', []);
        if (! array_key_exists($data['key'], $cartData)) return response()->json(['message' => 'Cart item not found.'], 404);
        if ($data['quantity'] > 0) {
            $line = $cart->items()->firstWhere('key', $data['key']);
            if (! $line) return response()->json(['message' => 'This product is no longer available.'], 422);
            if ($data['quantity'] > $line->max) return response()->json(['message' => 'Requested quantity exceeds available stock.'], 422);
        }
        if ($data['quantity'] === 0) unset($cartData[$data['key']]);
        else $cartData[$data['key']] = $data['quantity'];
        session(['cart' => $cartData]);
        return $this->cart($cart);
    }

    public function clearCart(CartService $cart)
    {
        $cart->clear();
        return response()->json(['message' => 'Cart cleared.', 'data' => [], 'totals' => $cart->totals(collect())]);
    }

    public function wishlist(Request $request)
    {
        $items = WishlistItem::where('user_id', $request->user()->id)->with('product.category', 'product.brand', 'product.variants')->latest()->get()
            ->filter(fn ($item) => $item->product && $item->product->is_active)->values();
        return response()->json(['data' => $items->map(fn ($item) => [
            'id' => $item->id, 'product_id' => $item->product->id,
            'name' => $item->product->name, 'slug' => $item->product->slug,
            'image' => $item->product->image_url, 'price' => (float) $item->product->final_price,
        ])]);
    }

    public function toggleWishlist(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);
        $item = WishlistItem::where('user_id', $request->user()->id)->where('product_id', $product->id)->first();
        if ($item) { $item->delete(); return response()->json(['wishlisted' => false]); }
        WishlistItem::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);
        return response()->json(['wishlisted' => true], 201);
    }



public function orders(Request $request)
{
    $orders = $request->user()
        ->orders()
        ->with([
            'items.product',
            'items.variant',
            'returnRequests.items',
        ])
        ->latest()
        ->paginate(10);

    foreach ($orders->getCollection() as $order) {
        $order->items->each(function ($item) {
            $item->append([
                'display_image',
                'display_name',
                'variant_label',
            ]);
        });
    }

    return response()->json($orders);
}

public function order(Request $request, string $number)
{
    $order = $request->user()
        ->orders()
        ->with([
            'items.product',
            'items.variant',
            'returnRequests.items',
        ])
        ->where('order_number', $number)
        ->firstOrFail();

    $order->items->each(function ($item) {
        $item->append([
            'display_image',
            'display_name',
            'variant_label',
        ]);
    });

    return response()->json(['data' => $order]);
}



    public function addresses(Request $request)
    {
        return response()->json(['data' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get()]);
    }

    public function saveAddress(Request $request)
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:40'], 'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'], 'address' => ['required', 'string', 'max:500'],
            'post_name' => ['nullable', 'string', 'max:100'], 'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'], 'pincode' => ['required', 'string', 'max:10'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
        $user = $request->user();
        return \DB::transaction(function () use ($user, $data) {
            $isFirstAddress = ! $user->addresses()->exists();
            if ($isFirstAddress) $data['is_default'] = true;
            if (($data['is_default'] ?? false)) $user->addresses()->update(['is_default' => false]);
            $address = $user->addresses()->create($data);
            return response()->json(['data' => $address], 201);
        });
    }

    public function updateAddress(Request $request, UserAddress $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'label' => ['sometimes', 'nullable', 'string', 'max:40'], 'name' => ['sometimes', 'required', 'string', 'max:120'],
            'phone' => ['sometimes', 'required', 'string', 'max:20'], 'address' => ['sometimes', 'required', 'string', 'max:500'],
            'post_name' => ['sometimes', 'nullable', 'string', 'max:100'], 'city' => ['sometimes', 'required', 'string', 'max:100'],
            'state' => ['sometimes', 'required', 'string', 'max:100'], 'pincode' => ['sometimes', 'required', 'string', 'max:10'],
        ]);
        $address->update($data);
        return response()->json(['data' => $address->fresh()]);
    }

    public function deleteAddress(Request $request, UserAddress $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $wasDefault = $address->is_default;
        $address->delete();
        if ($wasDefault) $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
        return response()->json(['message' => 'Address deleted.']);
    }

    public function setDefaultAddress(Request $request, UserAddress $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        \DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
        return response()->json(['data' => $address->fresh()]);
    }

    public function submitReview(Request $request, Product $product)
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'min:1', 'max:5'], 'title' => ['nullable', 'string', 'max:100'], 'comment' => ['required', 'string', 'min:5', 'max:1000']]);
        $user = $request->user();
        if (ProductReview::where('product_id', $product->id)->where('user_id', $user->id)->exists()) return response()->json(['message' => 'You already reviewed this product.'], 409);
        $order = $user->orders()->whereIn('status', ['delivered', 'completed'])->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->latest()->first();
        if (! $order) return response()->json(['message' => 'Only customers who purchased and received this item can review it.'], 403);
        $review = ProductReview::create(['product_id' => $product->id, 'user_id' => $user->id, 'order_id' => $order->id, 'rating' => $data['rating'], 'title' => $data['title'] ?? null, 'comment' => $data['comment'], 'status' => 'pending']);
        return response()->json(['message' => 'Review submitted for moderation.', 'data' => $review], 201);
    }
}
