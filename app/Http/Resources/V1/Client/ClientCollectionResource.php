<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Curated seasonal/style collection backed by active tags.
 *
 * @mixin Tag
 */
class ClientCollectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rooms = $this->relationLoaded('rooms') ? $this->rooms : collect();
        $firstRoom = $rooms->first();
        $fallbackImage = $firstRoom?->primaryImage?->image_path
            ?? $firstRoom?->images->first()?->image_path;

        $topShowroom = $rooms
            ->pluck('showroom')
            ->filter()
            ->groupBy('id')
            ->sortByDesc(fn ($group): int => $group->count())
            ->first()
            ?->first();

        return [
            'id' => $this->id,
            'name' => $this->localizedName(),
            'slug' => $this->slug,
            'image' => MediaUrl::from($this->image_path ?? $fallbackImage),
            'roomsCount' => (int) ($this->rooms_count ?? $rooms->count()),
            'featuredShowroom' => $topShowroom ? [
                'id' => $topShowroom->id,
                'name' => $topShowroom->name,
            ] : null,
        ];
    }
}
