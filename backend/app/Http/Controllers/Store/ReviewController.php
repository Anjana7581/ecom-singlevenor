<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'title'   => 'nullable|string|max:100',
            'comment' => 'required|string|min:5|max:1000',
        ]);

        $userId = auth()->id();

        // Already reviewed?
        if (ProductReview::where('product_id', $product->id)->where('user_id', $userId)->exists()) {
            return back()->with('error', 'You already reviewed this product.');
        }

        // Only purchased + delivered / completed can review
        $order = Order::where('user_id', $userId)
            ->whereIn('status', ['delivered', 'completed'])
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest()->first();

        if (!$order) {
            return back()->with('error', 'Only customers who purchased this item can review.');
        }

        ProductReview::create([
            'product_id' => $product->id,
            'user_id'    => $userId,
            'order_id'   => $order->id,
            'rating'     => $data['rating'],
            'title'      => $data['title'] ?? null,
            'comment'    => $data['comment'],
            'status'     => 'approved', // show immediately, no admin approval
        ]);

        return back()->with('success', 'Review submitted. Thank you!');
    }
}