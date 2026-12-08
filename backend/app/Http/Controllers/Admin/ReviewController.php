<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status');
        $rating = $request->input('rating');
        $search = trim($request->input('q', ''));

        $query = ProductReview::with(['product', 'user', 'order']);

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if (in_array((int) $rating, [1, 2, 3, 4, 5], true) && $rating !== null && $rating !== '') {
            $query->where('rating', (int) $rating);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('comment', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $reviews = $query->latest()->paginate(15)->withQueryString();

        return view('pages.admin.reviews.index', [
            'title' => 'Product Reviews',
            'reviews' => $reviews,
            'totalReviews' => ProductReview::count(),
            'pendingReviews' => ProductReview::where('status', 'pending')->count(),
            'approvedReviews' => ProductReview::where('status', 'approved')->count(),
            'rejectedReviews' => ProductReview::where('status', 'rejected')->count(),
        ]);
    }

    public function approve(ProductReview $review)
    {
        $review->update(['status' => 'approved']);

        return back()->with('success', 'Review approved successfully.');
    }

    public function reject(ProductReview $review)
    {
        $review->update(['status' => 'rejected']);

        return back()->with('success', 'Review rejected successfully.');
    }

    public function destroy(ProductReview $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted successfully.');
    }
}
