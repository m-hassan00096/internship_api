<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Package
 */
class ClientPackageCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rooms = $this->relationLoaded('rooms') ? $this->rooms : collect();
        $originalPrice = round((float) $rooms->sum(fn ($room): float => (float) $room->price), 2);
        $packagePrice = ! is_null($this->price) ? (float) $this->price : $originalPrice;
        $savings = $originalPrice > $packagePrice
            ? round($originalPrice - $packagePrice, 2)
            : 0.0;

        $isPromoted = $this->relationLoaded('promotions') && $this->promotions->isNotEmpty();
        $showroom = $this->showroom;
        $branch = ($showroom && $showroom->relationLoaded('mainBranch')) ? $showroom->mainBranch : null;
        $piecesCount = (int) $rooms->sum(
            static fn ($room): int => $room->relationLoaded('components')
                ? (int) $room->components->sum('quantity')
                : 0
        );
        $warranties = $rooms->pluck('warranty')->filter()->unique()->values()->all();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image' => MediaUrl::from($this->image_path),
            'isPromoted' => $isPromoted ? 1 : 0,
            'roomsCount' => (int) ($this->rooms_count ?? $rooms->count()),
            'piecesCount' => $piecesCount,
            'warranties' => $warranties,
            'price' => $packagePrice,
            'originalPrice' => $originalPrice,
            'savings' => $savings,
            'showroom' => $showroom ? [
                'id' => $showroom->id,
                'name' => $showroom->name,
                'isVerified' => $showroom->relationLoaded('activeVerification')
                    ? ($showroom->activeVerification !== null ? 1 : 0)
                    : ($showroom->isVerified() ? 1 : 0),
                'city' => $branch?->city,
                'phone' => $branch?->phone ?: $showroom->phone,
                'whatsapp' => $branch?->whatsapp ?: $showroom->whatsapp,
            ] : null,
            'rooms' => $rooms->map(static function ($room): array {
                $item = [
                    'id' => $room->id,
                    'name' => $room->name,
                    'categoryName' => $room->category?->localizedName(),
                ];

                if ($room->relationLoaded('primaryImage') || $room->relationLoaded('images')) {
                    $roomImage = $room->primaryImage?->image_path
                        ?? $room->images->first()?->image_path;
                    $item['image'] = MediaUrl::from($roomImage);
                }

                return $item;
            })->values()->all(),
        ];
    }
}
