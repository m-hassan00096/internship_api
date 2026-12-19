<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Review;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full showroom portfolio payload for the Showroom Details page.
 *
 * @mixin Showroom
 */
class ClientShowroomDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $branch = $this->relationLoaded('mainBranch') ? $this->mainBranch : null;
        $locationParts = array_filter([$branch?->city, $branch?->address]);
        $branches = $this->relationLoaded('branches') ? $this->branches : collect();
        $reviews = $this->portfolio_reviews ?? collect();

        return [
            'showroom' => [
                'id' => (int) $this->id,
                'name' => $this->name,
                'slug' => $this->slug,
                'bio' => $this->bio,
                'logo' => MediaUrl::from($this->logo),
                'coverImage' => MediaUrl::from($this->cover_image),
                'isVerified' => $this->relationLoaded('activeVerification')
                    ? ($this->activeVerification !== null ? 1 : 0)
                    : ($this->isVerified() ? 1 : 0),
                'isPromoted' => (int) ($this->is_promoted_order ?? 0),
                'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
                'reviewsCount' => (int) ($this->reviews_count ?? 0),
                'phone' => $branch?->phone ?: $this->phone,
                'whatsapp' => $branch?->whatsapp ?: $this->whatsapp,
                'city' => $branch?->city,
                'location' => ! empty($locationParts) ? implode(' • ', $locationParts) : null,
            ],
            'stats' => [
                'roomsCount' => (int) ($this->rooms_count ?? 0),
                'categoriesCount' => (int) ($this->categories_count ?? 0),
                'packagesCount' => (int) ($this->packages_count ?? 0),
            ],
            'tags' => $this->portfolio_tags ?? [],
            'packages' => $this->portfolio_packages ?? [],
            'rooms' => $this->portfolio_rooms ?? [],
            'collections' => $this->portfolio_collections ?? [],
            'ratingBreakdown' => $this->rating_breakdown ?? [],
            'myReview' => $this->my_review ?? null,
            'reviews' => $reviews->map(static function (Review $review): array {
                $reply = $review->relationLoaded('reply') ? $review->reply : null;

                return [
                    'id' => (int) $review->id,
                    'rating' => (int) $review->rating,
                    'comment' => $review->comment,
                    'createdAt' => $review->created_at?->toDateString(),
                    'user' => [
                        'name' => $review->user?->name ?? __('admin/user.anonymous_user'),
                        'avatar' => MediaUrl::from($review->user?->avatar),
                    ],
                    'reply' => $reply ? [
                        'reply' => $reply->reply,
                        'createdAt' => $reply->created_at?->toDateString(),
                    ] : null,
                ];
            })->values()->all(),
            'branches' => $branches->map(static fn (ShowroomBranch $b): array => [
                'id' => (int) $b->id,
                'name' => $b->name,
                'city' => $b->city,
                'address' => $b->address,
                'phone' => $b->phone,
                'whatsapp' => $b->whatsapp,
                'isMain' => $b->is_main ? 1 : 0,
            ])->values()->all(),
        ];
    }
}
