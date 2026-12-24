<?php

namespace App\Services\V1\Vendor;

use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Helpers\MediaUrl;
use App\Models\Package;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;

class VendorDashboardService
{
    public function __construct(
        private ShowroomService $showroomService
    ) {}

    /**
     * Get aggregated dashboard overview for the authenticated vendor's showroom.
     *
     * @return array<string, mixed>
     */
    public function getOverview(User $user): array
    {
        $showroom = $this->showroomService->getShowroom($user);
        $showroom->loadMissing(['activeContract', 'activeVerification']);

        $contract = $showroom->activeContract;
        $branchesCount = $showroom->branches()->count();

        $totalRooms = $showroom->rooms()->count();
        $publishedRooms = $showroom->rooms()->where('status', RoomStatus::PUBLISHED)->count();
        $draftRooms = $showroom->rooms()->where('status', RoomStatus::DRAFT)->count();

        $totalPackages = $showroom->packages()->count();
        $publishedPackages = $showroom->packages()->where('status', PackageStatus::PUBLISHED)->count();
        $draftPackages = $showroom->packages()->where('status', PackageStatus::DRAFT)->count();

        $totalPromotions = $showroom->promotions()->count();
        $activePromotions = $showroom->promotions()
            ->where('status', PromotionStatus::ACTIVE)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->count();
        $pendingPromotions = $showroom->promotions()->where('status', PromotionStatus::PENDING)->count();

        $approvedReviewsQuery = $showroom->reviews()->where('status', ReviewStatus::APPROVED);
        $approvedReviewsCount = (clone $approvedReviewsQuery)->count();
        $averageRating = $approvedReviewsCount > 0
            ? round((float) ((clone $approvedReviewsQuery)->avg('rating') ?? 0), 1)
            : 0.0;
        $pendingModerationReviews = $showroom->reviews()->where('status', ReviewStatus::PENDING)->count();
        $unrepliedReviews = $showroom->reviews()->whereDoesntHave('reply')->count();

        $maxRooms = (int) ($contract?->max_rooms ?? 0);
        $maxPackages = (int) ($contract?->max_packages ?? 0);

        $recentRooms = $showroom->rooms()
            ->with(['primaryImage'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(static fn (Room $room): array => [
                'id' => (int) $room->id,
                'name' => $room->name,
                'sku' => $room->sku,
                'price' => (float) $room->price,
                'finalPrice' => $room->finalPrice(),
                'status' => [
                    'value' => $room->status?->value,
                    'label' => $room->status?->label(),
                ],
                'primaryImage' => MediaUrl::from($room->primaryImage?->image_path),
                'createdAt' => $room->created_at?->toDateTimeString(),
            ])
            ->values()
            ->all();

        $recentReviews = $showroom->reviews()
            ->with(['user', 'reviewable', 'reply'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(static fn (Review $review): array => [
                'id' => (int) $review->id,
                'rating' => (int) $review->rating,
                'comment' => $review->comment,
                'status' => [
                    'value' => $review->status?->value,
                    'label' => $review->status?->label(),
                ],
                'userName' => $review->user?->name ?? $review->user?->phone,
                'reviewableType' => $review->reviewable_type,
                'reviewableName' => $review->reviewable?->name,
                'hasReply' => $review->reply !== null ? 1 : 0,
                'createdAt' => $review->created_at?->toDateTimeString(),
            ])
            ->values()
            ->all();

        return [
            'showroom' => [
                'id' => (int) $showroom->id,
                'name' => $showroom->name,
                'slug' => $showroom->slug,
                'logo' => MediaUrl::from($showroom->logo),
                'coverImage' => MediaUrl::from($showroom->cover_image),
                'status' => [
                    'value' => $showroom->status?->value,
                    'label' => $showroom->status?->label(),
                ],
                'isVerified' => $showroom->activeVerification !== null ? 1 : 0,
                'branchesCount' => $branchesCount,
            ],
            'contract' => $contract ? [
                'contractNumber' => $contract->contract_number,
                'startedAt' => $contract->started_at?->toDateString(),
                'endAt' => $contract->end_at?->toDateString(),
                'daysRemaining' => $contract->end_at ? max(0, (int) now()->startOfDay()->diffInDays($contract->end_at, false)) : 0,
                'status' => [
                    'value' => $contract->status?->value,
                    'label' => $contract->status?->label(),
                ],
            ] : null,
            'quota' => [
                'rooms' => [
                    'used' => $totalRooms,
                    'max' => $maxRooms,
                    'remaining' => max(0, $maxRooms - $totalRooms),
                ],
                'packages' => [
                    'used' => $totalPackages,
                    'max' => $maxPackages,
                    'remaining' => max(0, $maxPackages - $totalPackages),
                ],
            ],
            'summary' => [
                'rooms' => [
                    'total' => $totalRooms,
                    'published' => $publishedRooms,
                    'draft' => $draftRooms,
                ],
                'packages' => [
                    'total' => $totalPackages,
                    'published' => $publishedPackages,
                    'draft' => $draftPackages,
                ],
                'promotions' => [
                    'total' => $totalPromotions,
                    'active' => $activePromotions,
                    'pending' => $pendingPromotions,
                ],
                'reviews' => [
                    'totalApproved' => $approvedReviewsCount,
                    'averageRating' => $averageRating,
                    'pendingModeration' => $pendingModerationReviews,
                    'unreplied' => $unrepliedReviews,
                ],
            ],
            'recentRooms' => $recentRooms,
            'recentReviews' => $recentReviews,
        ];
    }
}
