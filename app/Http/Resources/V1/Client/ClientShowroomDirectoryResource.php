<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Showroom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Showroom card formatted for the Showrooms Directory page.
 *
 * @mixin Showroom
 */
class ClientShowroomDirectoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $branch = $this->relationLoaded('mainBranch') ? $this->mainBranch : null;
        $locationParts = array_filter([$branch?->city, $branch?->address]);

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo' => MediaUrl::from($this->logo),
            'coverImage' => MediaUrl::from($this->cover_image),
            'bio' => $this->bio,
            'isVerified' => $this->relationLoaded('activeVerification')
                ? ($this->activeVerification !== null ? 1 : 0)
                : ($this->isVerified() ? 1 : 0),
            'isPromoted' => (int) ($this->is_promoted_order ?? 0),
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
            'city' => $branch?->city,
            'location' => ! empty($locationParts) ? implode(' • ', $locationParts) : null,
            'roomsCount' => (int) ($this->rooms_count ?? 0),
            'categoriesCount' => (int) ($this->categories_count ?? 0),
            'packagesCount' => (int) ($this->packages_count ?? 0),
        ];
    }
}
