<?php

namespace App\Http\Resources\V1\Client;

use App\Enums\RoomAvailabilityStatus;
use App\Helpers\MediaUrl;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full furnishing package payload for the dedicated Package Details page.
 *
 * @mixin Package
 */
class ClientPackageDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rooms = $this->relationLoaded('rooms') ? $this->rooms : collect();
        $originalPrice = round((float) $rooms->sum(static fn ($room): float => (float) $room->price), 2);
        $packagePrice = ! is_null($this->price) ? (float) $this->price : $originalPrice;
        $savings = $originalPrice > $packagePrice
            ? round($originalPrice - $packagePrice, 2)
            : 0.0;
        $discountPercentage = ($originalPrice > 0 && $savings > 0)
            ? (int) round(($savings / $originalPrice) * 100)
            : 0;

        $isPromoted = $this->relationLoaded('promotions') && $this->promotions->isNotEmpty();
        $showroom = $this->showroom;
        $mainBranch = ($showroom && $showroom->relationLoaded('mainBranch')) ? $showroom->mainBranch : null;

        $allComponents = $rooms->flatMap(
            static fn ($room) => $room->relationLoaded('components') ? $room->components : collect()
        );
        $piecesCount = (int) $rooms->sum(
            static fn ($room): int => $room->relationLoaded('components')
                ? (int) $room->components->sum('quantity')
                : 0
        );

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            'image' => MediaUrl::from($this->image_path),
            'isPromoted' => $isPromoted ? 1 : 0,
            'roomsCount' => $rooms->count(),
            'piecesCount' => $piecesCount,
            'price' => $packagePrice,
            'originalPrice' => $originalPrice,
            'savings' => $savings,
            'discountPercentage' => $discountPercentage,
            'highlights' => [
                'preparationDays' => $rooms->pluck('preparation_days')->filter()->max(),
                'warranties' => $rooms->pluck('warranty')->filter()->unique()->values()->all(),
                'materials' => ClientComparisonRoomResource::extractMaterials($allComponents),
            ],
            'showroom' => $showroom ? [
                'id' => (int) $showroom->id,
                'name' => $showroom->name,
                'slug' => $showroom->slug,
                'bio' => $showroom->bio,
                'logo' => MediaUrl::from($showroom->logo),
                'isVerified' => $showroom->relationLoaded('activeVerification')
                    ? ($showroom->activeVerification !== null ? 1 : 0)
                    : ($showroom->isVerified() ? 1 : 0),
                'phone' => $mainBranch?->phone ?: $showroom->phone,
                'whatsapp' => $mainBranch?->whatsapp ?: $showroom->whatsapp,
                'mainBranch' => $mainBranch ? [
                    'id' => (int) $mainBranch->id,
                    'name' => $mainBranch->name,
                    'city' => $mainBranch->city,
                    'address' => $mainBranch->address,
                ] : null,
                'branchesCount' => (int) ($showroom->branches_count ?? 0),
                'roomsCount' => (int) ($showroom->rooms_count ?? 0),
                'ratingAvg' => round((float) ($showroom->approved_reviews_avg ?? 0), 1),
                'reviewsCount' => (int) ($showroom->approved_reviews_count ?? 0),
            ] : null,
            'rooms' => $rooms->map(static function ($room): array {
                $roomComponents = $room->relationLoaded('components') ? $room->components : collect();
                $roomImage = $room->primaryImage?->image_path ?? $room->images->first()?->image_path;
                $availability = $room->availability_status instanceof RoomAvailabilityStatus
                    ? $room->availability_status
                    : RoomAvailabilityStatus::tryFrom((int) $room->availability_status);

                return [
                    'id' => (int) $room->id,
                    'name' => $room->name,
                    'sku' => $room->sku,
                    'description' => $room->description,
                    'image' => MediaUrl::from($roomImage),
                    'price' => (float) $room->price,
                    'availabilityStatus' => [
                        'value' => $availability?->value,
                        'name' => $availability?->name,
                        'label' => $availability?->label(),
                    ],
                    'preparationDays' => $room->preparation_days,
                    'warranty' => $room->warranty,
                    'piecesCount' => (int) $roomComponents->sum('quantity'),
                    'category' => $room->category ? [
                        'id' => (int) $room->category->id,
                        'name' => $room->category->localizedName(),
                    ] : null,
                    'componentsSummary' => ClientComparisonRoomResource::extractComponentsSummary($roomComponents),
                    'components' => $roomComponents->map(static function ($component): array {
                        $attributes = $component->relationLoaded('attributes') ? $component->attributes : collect();

                        return [
                            'id' => (int) $component->id,
                            'name' => $component->name,
                            'quantity' => (int) $component->quantity,
                            'description' => $component->description,
                            'image' => MediaUrl::from($component->image_path),
                            'attributes' => $attributes->map(static fn ($attr): array => [
                                'name' => $attr->name,
                                'value' => $attr->value,
                                'unit' => $attr->unit,
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
            'faqs' => $this->package_faqs ?? [],
            'relatedPackages' => $this->related_packages ?? [],
        ];
    }
}
