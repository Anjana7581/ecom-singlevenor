<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReturnRequestController extends Controller
{
    public function index(Request $request)
    {
        $returns = ReturnRequest::with([
            'order',
            'user',
            'items',
        ])
            ->when($request->status, fn ($query, $status) =>
                $query->where('status', $status)
            )
            ->when($request->q, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('order', fn ($o) =>
                        $o->where('order_number', 'like', "%{$search}%")
                    )->orWhereHas('user', fn ($u) =>
                        $u->where('name', 'like', "%{$search}%")
                    );
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.returns.index', [
            'title' => 'Return Requests',
            'returns' => $returns,
        ]);
    }

    public function show(ReturnRequest $returnRequest)
    {
        $returnRequest->load([
            'order.items',
            'user',
            'items.orderItem',
            'media',
        ]);

        return view('pages.admin.returns.show', [
            'title' => 'Return Request #' . $returnRequest->id,
            'returnRequest' => $returnRequest,
        ]);
    }

    public function media(ReturnRequest $returnRequest, $media)
    {
        $file = $returnRequest->media()->findOrFail($media);

        $path = $file->file_path;

        abort_unless(
            Storage::disk('local')->exists($path),
            404
        );

        $absolutePath = Storage::disk('local')->path($path);

        return response()->file($absolutePath, [
            'Content-Type' => $file->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="' .
                basename($file->original_name ?: 'return-evidence') . '"',
        ]);
    }

    public function approve(ReturnRequest $returnRequest)
    {
        if ($returnRequest->status !== 'pending') {
            return back()->with(
                'error',
                'Only pending requests can be approved.'
            );
        }

        $returnRequest->update([
            'status' => 'approved',
        ]);

        return back()->with('success', 'Return request approved.');
    }

    public function reject(Request $request, ReturnRequest $returnRequest)
    {
        if ($returnRequest->status !== 'pending') {
            return back()->with(
                'error',
                'Only pending requests can be rejected.'
            );
        }

        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:2000'],
        ]);

        $returnRequest->update([
            'status' => 'rejected',
            'admin_note' => $data['admin_note'],
        ]);

        return back()->with('success', 'Return request rejected.');
    }

    public function markReceived(
        ReturnRequest $returnRequest,
        StockService $stock
    ) {
        DB::transaction(function () use ($returnRequest, $stock) {
            $return = ReturnRequest::with('items.orderItem')
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if ($return->status !== 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'Only approved returns can be marked as received.',
                ]);
            }

            $itemsToRestock = collect();

            foreach ($return->items as $item) {
                if ($item->restocked_at) {
                    continue;
                }

                if (! $item->orderItem) {
                    throw ValidationException::withMessages([
                        'items' => 'An original order item is missing. Stock was not restored.',
                    ]);
                }

                $orderItem = clone $item->orderItem;
                $orderItem->qty = (int) $item->quantity;

                $itemsToRestock->push($orderItem);
            }

            if ($itemsToRestock->isNotEmpty()) {
                $stock->restore($itemsToRestock);
            }

            foreach ($return->items as $item) {
                if (! $item->restocked_at) {
                    $item->update([
                        'restocked_at' => now(),
                    ]);
                }
            }

            $return->update([
                'status' => 'received',
            ]);
        });

        return back()->with(
            'success',
            'Returned items marked as received. Eligible stock has been restored.'
        );
    }

    /**
     * Calculate refund from the saved return items.
     * The browser/admin form is never trusted for this amount.
     */
    private function calculateRefundAmount(ReturnRequest $returnRequest): float
    {
        $returnRequest->loadMissing('items');

        $amountInPaise = $returnRequest->items->sum(function ($item) {
            $unitPriceInPaise = (int) round(
                (float) $item->unit_price * 100
            );

            return $unitPriceInPaise * (int) $item->quantity;
        });

        return round($amountInPaise / 100, 2);
    }

    public function complete(Request $request, ReturnRequest $returnRequest)
    {
        $data = $request->validate([
            'refund_method' => ['nullable', 'string', 'max:100'],
            'refund_status' => [
                'required',
                'in:pending,processing,completed,failed',
            ],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($returnRequest, $data) {
            $return = ReturnRequest::with('items')
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            if ($return->status !== 'received') {
                throw ValidationException::withMessages([
                    'status' => 'Only received returns can be completed.',
                ]);
            }

            $refundAmount = $this->calculateRefundAmount($return);

            $return->update([
                'status' => 'completed',
                'refund_amount' => $refundAmount,
                'refund_method' => $data['refund_method'] ?? null,
                'refund_status' => $data['refund_status'],
                'refunded_at' => $data['refund_status'] === 'completed'
                    ? now()
                    : null,
                'admin_note' => $data['admin_note'] ?? $return->admin_note,
            ]);
        });

        return back()->with(
            'success',
            'Return completed. The refund amount was calculated automatically from the returned products.'
        );
    }

    public function updateRefund(Request $request, ReturnRequest $returnRequest)
    {
        $data = $request->validate([
            'refund_method' => ['nullable', 'string', 'max:100'],
            'refund_status' => [
                'required',
                'in:pending,processing,completed,failed',
            ],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($returnRequest, $data) {
            $return = ReturnRequest::with('items')
                ->lockForUpdate()
                ->findOrFail($returnRequest->id);

            // Recalculate from the saved return items every time.
            $refundAmount = $this->calculateRefundAmount($return);

            $return->update([
                'refund_amount' => $refundAmount,
                'refund_method' => $data['refund_method'] ?? $return->refund_method,
                'refund_status' => $data['refund_status'],
                'refunded_at' => $data['refund_status'] === 'completed'
                    ? ($return->refunded_at ?: now())
                    : null,
                'admin_note' => $data['admin_note'] ?? $return->admin_note,
            ]);
        });

        return back()->with(
            'success',
            'Refund information updated. The amount was recalculated automatically.'
        );
    }
}
