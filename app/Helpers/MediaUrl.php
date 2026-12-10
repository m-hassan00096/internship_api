<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class MediaUrl
{
    /**
     * Resolve a stored disk path or external URL into a public URL.
     */
    public static function from(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : Storage::url($path);
    }
}
