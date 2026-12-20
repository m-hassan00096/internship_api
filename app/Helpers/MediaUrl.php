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

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $relativePath = str_starts_with($path, '/storage/')
            ? $path
            : Storage::url(ltrim($path, '/'));

        return str_starts_with($relativePath, 'http')
            ? $relativePath
            : url($relativePath);
    }
}
