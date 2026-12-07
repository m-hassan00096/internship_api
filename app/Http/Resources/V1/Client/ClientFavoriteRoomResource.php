<?php

namespace App\Http\Resources\V1\Client;

use App\Enums\RoomAvailabilityStatus;
use App\Helpers\MediaUrl;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Room card payload formatted for the Client Favorites page.
 *
 * @mixin Room
 */
class ClientFavoriteRoomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imagePath = $this->primaryImage?->image_path
            ?? $this->images->first()?->image_path;

        $availability = $this->availability_status instanceof RoomAvailabilityStatus
            ? $this->availability_status
            : RoomAvailabilityStatus::tryFrom((int) $this->availability_status);

        $components = $this->relationLoaded('components') ? $this->components : collect();

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image' => MediaUrl::from($imagePath),
            'isSaved' => 1,
            'availabilityStatus' => [
                'value' => $availability?->value,
                'name' => $availability?->name,
                'label' => $availability?->label(),
            ],
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
            'showroom' => $this->showroom ? [
                'id' => $this->showroom->id,
                'name' => $this->showroom->name,
                'isVerified' => $this->showroom->relationLoaded('activeVerification')
                    && $this->showroom->activeVerification !== null ? 1 : 0,
            ] : null,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->localizedName(),
            ] : null,
            'price' => (float) $this->price,
            'finalPrice' => $this->finalPrice(),
            'hasDiscount' => $this->hasDiscount() ? 1 : 0,
            'discountAmount' => $this->discountAmount(),
            'componentsSummary' => ClientComparisonRoomResource::extractComponentsSummary($components),
        ];
    }
}
