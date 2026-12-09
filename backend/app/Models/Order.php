<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    // NOTE: 'post_name' was missing here before, so the post office name typed at
    // checkout was silently dropped and never reached the admin / label / invoice.
    protected $fillable = [
        'order_number', 'user_id', 'name', 'phone', 'email', 'address', 'post_name', 'city', 'state',
        'pincode', 'notes', 'subtotal', 'shipping', 'discount', 'total', 'payment_method', 'payment_status', 'razorpay_order_id', 'razorpay_payment_id', 'status',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function returnRequests()
    {
        return $this->hasMany(\App\Models\ReturnRequest::class);
    }
    // phone in WhatsApp format (adds India code 91 to 10 digit numbers)
    public function getWhatsappPhoneAttribute(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->phone);

        return strlen($digits) === 10 ? '91' . $digits : $digits;
    }

    // Full delivery address in one line, post office included
    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->post_name ? 'Post: ' . $this->post_name : null,
            $this->city,
            $this->state,
        ])->filter()->implode(', ') . ($this->pincode ? ' - ' . $this->pincode : '');
    }
}