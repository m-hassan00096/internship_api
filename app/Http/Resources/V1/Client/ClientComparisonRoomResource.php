<?php

namespace App\Http\Resources\V1\Client;

use App\Enums\RoomAvailabilityStatus;
use App\Helpers\MediaUrl;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Full room comparison payload for the dedicated comparison page.
 *
 * @mixin Room
 */
class ClientComparisonRoomResource extends JsonResource
{
    /**
     * @param  Collection<int, mixed>  $components
     * @return array<int, string>
     */
    public static function extractMaterials(Collection $components): array
    {
        return $components
            ->flatMap(static fn ($component) => $component->attributes ?? collect())
            ->map(static fn ($attr): string => trim($attr->name.': '.$attr->value.($attr->unit ? ' '.$attr->unit : '')))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, mixed>  $components
     * @return array<int, string>
     */
    public static function extractComponentsSummary(Collection $components): array
    {
        return $components->map(
            static fn ($component): string => ($component->quantity > 1 ? $component->quantity.' × ' : '').$component->name
        )->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imagePath = $this->primaryImage?->image_path
            ?? $this->images->first()?->image_path;

        $components = $this->relationLoaded('components') ? $this->components : collect();
        $branches = ($this->showroom && $this->showroom->relationLoaded('branches'))
            ? $this->showroom->branches
            : collect();

        $availability = $this->availability_status instanceof RoomAvailabilityStatus
            ? $this->availability_status
            : RoomAvailabilityStatus::tryFrom((int) $this->availability_status);

        $showroom = $this->showroom;
        $mainBranch = ($showroom && $showroom->relationLoaded('mainBranch')) ? $showroom->mainBranch : null;

        $showroomData = $showroom ? [
            'id' => $showroom->id,
            'name' => $showroom->name,
            'slug' => $showroom->slug,
            'city' => $mainBranch?->city,
            'whatsapp' => $showroom->whatsapp ?: $mainBranch?->whatsapp,
            'branchesCount' => $branches->count(),
            'branches' => $branches->map(static fn ($branch): array => [
                'id' => $branch->id,
                'name' => $branch->name,
                'city' => $branch->city,
                'address' => $branch->address,
            ])->values()->all(),
        ] : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image' => MediaUrl::from($imagePath),
            'price' => (float) $this->price,
            'finalPrice' => $this->finalPrice(),
            'hasDiscount' => $this->hasDiscount() ? 1 : 0,
            'discountAmount' => $this->discountAmount(),
            'isLowestPrice' => (int) ($this->is_lowest_price ?? 0),
            'isSaved' => ! empty($this->is_saved) ? 1 : 0,
            'availabilityStatus' => [
                'value' => $availability?->value,
                'name' => $availability?->name,
                'label' => $availability?->label(),
            ],
            'preparationDays' => $this->preparation_days,
            'warranty' => $this->warranty,
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
            'showroom' => $showroomData,
            'tags' => $this->relationLoaded('tags')
                ? $this->tags->map(static fn ($tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->localizedName(),
                    'slug' => $tag->slug,
                ])->values()->all()
                : [],
            'packages' => $this->relationLoaded('packages')
                ? $this->packages->map(static fn ($package): array => [
                    'id' => $package->id,
                    'name' => $package->name,
                    'price' => ! is_null($package->price) ? (float) $package->price : null,
                ])->values()->all()
                : [],
            'componentsCount' => $components->isNotEmpty()
                ? max($components->count(), (int) $components->sum('quantity'))
                : 0,
            'materials' => self::extractMaterials($components),
            'components' => $components->map(static function ($component): array {
                return [
                    'id' => $component->id,
                    'name' => $component->name,
                    'quantity' => (int) $component->quantity,
                    'description' => $component->description,
                    'attributes' => $component->attributes->map(static fn ($attr): array => [
                        'name' => $attr->name,
                        'value' => $attr->value,
                        'unit' => $attr->unit,
                    ])->values()->all(),
                ];
            })->values()->all(),
        ];
    }
}
