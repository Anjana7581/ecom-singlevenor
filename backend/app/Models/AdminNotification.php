<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = ['type', 'title', 'message', 'link', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];

    // Renamed from push() — push() already exists in Model, cannot be static
    public static function notifyAdmin($type, $title, $message, $link = null)
    {
        return static::create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link' => $link,
        ]);
    }

    public function icon(): string
    {
        return match ($this->type) {
            'order_placed' => '🛒',
            'order_cancelled' => '❌',
            'payment' => '💰',
            'order_shipped' => '🚚',
            'order_delivered' => '✅',
            'low_stock' => '⚠️',
            default => '🔔',
        };
    }
}