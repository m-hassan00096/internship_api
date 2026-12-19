<?php

namespace App\Http\Resources\V1\Client;

use App\Enums\RoomAvailabilityStatus;
use App\Helpers\MediaUrl;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomComponent;
use App\Models\RoomComponentAttribute;
use App\Models\RoomImage;
use App\Models\ShowroomBranch;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full room specification payload for the Client Room Details page.
 *
 * @mixin Room
 */
class ClientRoomDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $availability = $this->availability_status instanceof RoomAvailabilityStatus
            ? $this->availability_status
            : RoomAvailabilityStatus::tryFrom((int) $this->availability_status);

        $isPromoted = $this->relationLoaded('promotions') && $this->promotions->isNotEmpty();
        $images = $this->relationLoaded('images') ? $this->images : collect();
        $components = $this->relationLoaded('components') ? $this->components : collect();
        $tags = $this->relationLoaded('tags') ? $this->tags : collect();
        $reviews = $this->room_reviews ?? collect();

        $showroom = $this->showroom;
        $mainBranch = ($showroom && $showroom->relationLoaded('mainBranch')) ? $showroom->mainBranch : null;
        $branches = ($showroom && $showroom->relationLoaded('branches')) ? $showroom->branches : collect();
        $locationParts = array_filter([$mainBranch?->city, $mainBranch?->address]);

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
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
            'ratingBreakdown' => $this->rating_breakdown ?? [],
            'myReview' => $this->my_review ?? null,
            'category' => $this->category ? [
                'id' => (int) $this->category->id,
                'name' => $this->category->localizedName(),
                'slug' => $this->category->slug,
            ] : null,
            'images' => $images->map(static fn (RoomImage $image): array => [
                'id' => (int) $image->id,
                'url' => MediaUrl::from($image->image_path),
                'isPrimary' => $image->is_primary ? 1 : 0,
            ])->values()->all(),
            'componentsCount' => $components->count(),
            'components' => $components->map(static function (RoomComponent $component): array {
                $attributes = $component->relationLoaded('attributes') ? $component->attributes : collect();

                return [
                    'id' => (int) $component->id,
                    'name' => $component->name,
                    'quantity' => (int) $component->quantity,
                    'image' => MediaUrl::from($component->image_path),
                    'description' => $component->description,
                    'attributes' => $attributes->map(static fn (RoomComponentAttribute $attr): array => [
                        'name' => $attr->name,
                        'value' => $attr->value,
                        'unit' => $attr->unit,
                    ])->values()->all(),
                ];
            })->values()->all(),
            'materials' => ClientComparisonRoomResource::extractMaterials($components),
            'tags' => $tags->map(static fn (Tag $tag): array => [
                'id' => (int) $tag->id,
                'name' => $tag->localizedName(),
                'slug' => $tag->slug,
            ])->values()->all(),
            'packages' => $this->detail_packages ?? [],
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
                'city' => $mainBranch?->city,
                'location' => ! empty($locationParts) ? implode(' • ', $locationParts) : null,
                'ratingAvg' => round((float) ($showroom->approved_reviews_avg ?? 0), 1),
                'reviewsCount' => (int) ($showroom->approved_reviews_count ?? 0),
                'branches' => $branches->map(static fn (ShowroomBranch $branch): array => [
                    'id' => (int) $branch->id,
                    'name' => $branch->name,
                    'city' => $branch->city,
                    'address' => $branch->address,
                    'phone' => $branch->phone,
                    'whatsapp' => $branch->whatsapp,
                    'isMain' => $branch->is_main ? 1 : 0,
                ])->values()->all(),
            ] : null,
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
            'relatedRooms' => $this->related_rooms ?? [],
        ];
    }
}
