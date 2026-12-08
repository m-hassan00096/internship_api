<?php

namespace App\Http\Resources\V1\Client;

use App\Enums\RoomAvailabilityStatus;
use App\Helpers\MediaUrl;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Room catalog card payload for the Client Rooms Directory.
 *
 * @mixin Room
 */
class ClientRoomCatalogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imagePath = $this->primaryImage?->image_path
            ?? $this->images->first()?->image_path;

        $isPromoted = $this->relationLoaded('promotions') && $this->promotions->isNotEmpty();

        $availability = $this->availability_status instanceof RoomAvailabilityStatus
            ? $this->availability_status
            : RoomAvailabilityStatus::tryFrom((int) $this->availability_status);

        $showroom = $this->showroom;

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            'image' => MediaUrl::from($imagePath),
            'price' => (float) $this->price,
            'finalPrice' => $this->finalPrice(),
            'hasDiscount' => $this->hasDiscount() ? 1 : 0,
            'discountAmount' => $this->discountAmount(),
            'availabilityStatus' => [
                'value' => $availability?->value,
                'name' => $availability?->name,
                'label' => $availability?->label(),
            ],
            'preparationDays' => $this->preparation_days,
            'warranty' => $this->warranty,
            'isPromoted' => $isPromoted ? 1 : 0,
            'isSaved' => ! empty($this->is_saved) ? 1 : 0,
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
            'category' => $this->category ? [
                'id' => (int) $this->category->id,
                'name' => $this->category->localizedName(),
            ] : null,
            'showroom' => $showroom ? [
                'id' => (int) $showroom->id,
                'name' => $showroom->name,
                'slug' => $showroom->slug,
                'isVerified' => $showroom->relationLoaded('activeVerification')
                    ? ($showroom->activeVerification !== null ? 1 : 0)
                    : ($showroom->isVerified() ? 1 : 0),
            ] : null,
            'componentsSummary' => $this->relationLoaded('components')
                ? $this->components->pluck('name')->take(4)->values()->all()
                : [],
        ];
    }
}
