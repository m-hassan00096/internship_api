<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Showroom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Showroom
 */
class ClientShowroomCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $branch = $this->relationLoaded('mainBranch') ? $this->mainBranch : null;
        $locationParts = array_filter([$branch?->city, $branch?->address]);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo' => $this->when($request->routeIs('client.search'), fn (): ?string => MediaUrl::from($this->logo)),
            'coverImage' => MediaUrl::from($this->cover_image),
            'isVerified' => $this->relationLoaded('activeVerification')
                ? ($this->activeVerification !== null ? 1 : 0)
                : ($this->isVerified() ? 1 : 0),
            'isPromoted' => (int) ($this->is_promoted_order ?? 0),
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'location' => ! empty($locationParts) ? implode(' • ', $locationParts) : null,
            'roomsCount' => (int) ($this->rooms_count ?? 0),
            'packagesCount' => (int) ($this->packages_count ?? 0),
        ];
    }
}
