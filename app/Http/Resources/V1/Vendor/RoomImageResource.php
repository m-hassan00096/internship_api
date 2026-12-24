<?php

namespace App\Http\Resources\V1\Vendor;

use App\Helpers\MediaUrl;
use App\Models\RoomImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin RoomImage
 */
class RoomImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'imagePath' => $this->image_path,
            'url' => MediaUrl::from($this->image_path),
            'isPrimary' => $this->is_primary ? 1 : 0,
            'sortOrder' => (int) $this->sort_order,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
