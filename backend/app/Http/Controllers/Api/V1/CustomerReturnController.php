<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CustomerReturnController extends Controller
{
    public function index(Request $request)
    {
        $returns = ReturnRequest::with([
            'order:id,order_number,status',
            'items',
            'media:id,return_request_id,original_name,mime_type,media_type,file_size,created_at',
        ])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return response()->json($returns);
    }

    public function store(Request $request, string $number)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:100'],
            'customer_note' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => [
                'required', 'integer', 'distinct', 'exists:order_items,id',
            ],
            'items.*.quantity' => [
                'required', 'integer', 'min:1', 'max:99',
            ],

            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => [
                'required', 'file', 'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],

            'video' => [
                'nullable', 'file',
                'mimes:mp4,mov,webm',
                'max:30720',
            ],
        ]);

        $storedPaths = [];

        try {
            $return = DB::transaction(function () use (
                $request,
                $number,
                $data,
                &$storedPaths
            ) {
                $order = $request->user()->orders()
                    ->where('order_number', $number)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->status !== 'delivered') {
                    throw ValidationException::withMessages([
                        'order' => 'Returns can only be requested for delivered orders.',
                    ]);
                }

                $orderItems = $order->items()
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $return = ReturnRequest::create([
                    'order_id' => $order->id,
                    'user_id' => $request->user()->id,
                    'status' => 'pending',
                    'reason' => $data['reason'],
                    'customer_note' => $data['customer_note'] ?? null,
                    'refund_status' => 'pending',
                ]);

                foreach ($data['items'] as $requestedItem) {
                    $orderItem = $orderItems->get(
                        (int) $requestedItem['order_item_id']
                    );

                    if (! $orderItem) {
                        throw ValidationException::withMessages([
                            'items' => 'A selected product does not belong to this order.',
                        ]);
                    }

                    $alreadyRequested = DB::table('return_request_items')
                        ->join(
                            'return_requests',
                            'return_requests.id',
                            '=',
                            'return_request_items.return_request_id'
                        )
                        ->where('return_requests.order_id', $order->id)
                        ->where(
                            'return_request_items.order_item_id',
                            $orderItem->id
                        )
                        ->where('return_requests.status', '!=', 'rejected')
                        ->sum('return_request_items.quantity');

                    $remaining = (int) $orderItem->qty - (int) $alreadyRequested;
                    $quantity = (int) $requestedItem['quantity'];

                    if ($quantity > $remaining) {
                        throw ValidationException::withMessages([
                            'items' => "Only {$remaining} unit(s) remain eligible for {$orderItem->name}.",
                        ]);
                    }

                    $return->items()->create([
                        'order_item_id' => $orderItem->id,
                        'product_name' => $orderItem->name,
                        'variant_name' => $orderItem->variant_name ?: $orderItem->color,
                        'quantity' => $quantity,
                        'unit_price' => $orderItem->price,
                    ]);
                }

                $uploads = [];

                foreach ($request->file('photos', []) as $photo) {
                    $uploads[] = [
                        'file' => $photo,
                        'type' => 'image',
                    ];
                }

                if ($request->hasFile('video')) {
                    $uploads[] = [
                        'file' => $request->file('video'),
                        'type' => 'video',
                    ];
                }

                foreach ($uploads as $upload) {
                    $file = $upload['file'];

                    $path = Storage::disk('local')->putFile(
                        'return-evidence/' . $return->id,
                        $file
                    );

                    if (! $path) {
                        throw new \RuntimeException('Unable to save return evidence.');
                    }

                    $storedPaths[] = $path;

                    $return->media()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'media_type' => $upload['type'],
                        'file_size' => $file->getSize(),
                    ]);
                }

                return $return;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Your return request has been submitted successfully.',
            'data' => $return->load([
                'order:id,order_number,status',
                'items',
                'media:id,return_request_id,original_name,mime_type,media_type,file_size,created_at',
            ]),
        ], 201);
    }

    public function show(Request $request, ReturnRequest $returnRequest)
    {
        abort_unless(
            $returnRequest->user_id === $request->user()->id,
            404
        );

        return response()->json([
            'data' => $returnRequest->load([
                'order:id,order_number,status',
                'items',
                'media:id,return_request_id,original_name,mime_type,media_type,file_size,created_at',
            ]),
        ]);
    }
}
