<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Lightweight room representation for the vendor rooms table view.
 *
 * @mixin Room
 */
class RoomListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof RoomStatus
            ? $this->status
            : RoomStatus::tryFrom((int) $this->status);

        $availability = $this->availability_status instanceof RoomAvailabilityStatus
            ? $this->availability_status
            : RoomAvailabilityStatus::tryFrom((int) $this->availability_status);

        $imagePath = $this->primaryImage?->image_path
            ?? $this->images->first()?->image_path;

        $imageUrl = $imagePath
            ? (str_starts_with($imagePath, 'http') ? $imagePath : Storage::url($imagePath))
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'image' => $imageUrl,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->localizedName(),
            ] : null,
            'price' => (float) $this->price,
            'availabilityStatus' => [
                'value' => $availability?->value,
                'name' => $availability?->name,
                'label' => $availability?->label(),
            ],
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'updatedAt' => $this->updated_at?->diffForHumans(),
            'updatedAtFormatted' => $this->updated_at?->format('Y-m-d h:i A'),
        ];
    }
}
