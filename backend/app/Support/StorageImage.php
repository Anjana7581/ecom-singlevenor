<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Builds public URLs for uploaded images on the "public" disk.
 *
 * When the database points at an upload that is missing on this machine
 * (e.g. a DB dump imported without the storage/app/public files), it falls
 * back to a crisp SVG illustration that matches the product type (glasses,
 * audio, watch, phone, accessory) so pages never show broken or blurry
 * images. Once the real file is uploaded, the real photo is used again.
 */
class StorageImage
{
    private const KINDS = [
        // audio first so "neckband" is not mistaken for a watch "band"
        'audio' => ['audio', 'earbud', 'buds', 'headset', 'headphone', 'neckband', 'speaker', 'airpod'],
        'glasses' => ['glass', 'frame', 'sunglass', 'spectacle', 'eyewear', 'aviator', 'wayfarer'],
        'watch' => ['watch', 'wearable', 'band'],
        'phone' => ['phone', 'mobile'],
    ];

    /**
     * @param  string|null  $hint  words describing the item (category slug, product name)
     *                             used to pick a matching fallback illustration
     */
    public static function url(?string $path, int $seed = 0, ?string $hint = null): ?string
    {
        if (! $path) {
            return null;
        }

        if (Storage::disk('public')->exists($path)) {
            return asset('storage/' . $path);
        }

        return self::fallback($hint);
    }

    public static function fallback(?string $hint = null): string
    {
        return asset('storefront/img/fallback/' . self::kind($hint) . '.svg');
    }

    public static function kind(?string $hint): string
    {
        $hint = strtolower((string) $hint);

        foreach (self::KINDS as $kind => $words) {
            foreach ($words as $word) {
                if (str_contains($hint, $word)) {
                    return $kind;
                }
            }
        }

        return 'accessory';
    }

    public static function exists(?string $path): bool
    {
        return $path && Storage::disk('public')->exists($path);
    }
}
