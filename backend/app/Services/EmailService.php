<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EmailService
{
    public function send(
        string $reference,
        string $event,
        ?string $recipient,
        string $subject,
        string $view,
        array $data = [],
        ?Order $order = null
    ): bool {
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Prevent duplicate emails for the same event.
        $existing = EmailLog::where('reference', $reference)->first();

        if ($existing && $existing->status === 'sent') {
            return true;
        }

        $log = EmailLog::updateOrCreate(
            ['reference' => $reference],
            [
                'order_id' => $order?->id,
                'event' => $event,
                'recipient' => $recipient,
                'subject' => $subject,
                'status' => 'pending',
                'error' => null,
            ]
        );

        try {
            $setting = Setting::current();

            $branding = [
                'setting' => $setting,
                'logoUrl' => $setting->logo
                    ? url(Storage::disk('public')->url($setting->logo))
                    : null,
                'siteUrl' => config('app.url'),
            ];

            Mail::send(
                $view,
                array_merge($branding, $data),
                function ($message) use ($recipient, $subject, $setting) {
                    $message->to($recipient)->subject($subject);

                    // Keep the authenticated SMTP sender from .env.
                    if (filter_var($setting->email, FILTER_VALIDATE_EMAIL)) {
                        $message->replyTo($setting->email, $setting->site_name);
                    }
                }
            );

            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error' => null,
            ]);

            return true;
        } catch (Throwable $e) {
            report($e);

            $log->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function welcome($user): bool
    {
        return $this->send(
            'welcome-user-' . $user->id,
            'welcome',
            $user->email,
            'Welcome to ' . Setting::current()->site_name,
            'emails.welcome',
            ['user' => $user]
        );
    }

    public function orderConfirmation(Order $order): bool
    {
        $order->loadMissing('items');

        return $this->send(
            'order-confirmation-' . $order->id,
            'order_confirmation',
            $order->email ?: $order->user?->email,
            'Order Confirmed - ' . $order->order_number,
            'emails.order-confirmation',
            ['order' => $order],
            $order
        );
    }

    public function paymentConfirmation(Order $order): bool
    {
        $order->loadMissing('items');

        return $this->send(
            'payment-confirmation-' . $order->id,
            'payment_confirmation',
            $order->email ?: $order->user?->email,
            'Payment Received - ' . $order->order_number,
            'emails.payment-confirmation',
            ['order' => $order],
            $order
        );
    }

    public function orderStatus(Order $order, string $oldStatus): bool
    {
        $order->loadMissing('items');

        $status = ucfirst($order->status);

        return $this->send(
            'order-status-' . $order->id . '-' . $order->status,
            'order_status',
            $order->email ?: $order->user?->email,
            'Order Update - ' . $order->order_number,
            'emails.order-status',
            [
                'order' => $order,
                'oldStatus' => ucfirst($oldStatus),
            ],
            $order
        );
    }
}