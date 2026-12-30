<?php

namespace App\Services\V1\Vendor;

use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Enums\UserScope;
use App\Helpers\MediaUrl;
use App\Models\Room;
use App\Models\User;
use App\Services\V1\Admin\AdminDashboardService;

class VendorAnalyticsService
{
    public function __construct(
        private ShowroomService $showroomService,
        private AdminDashboardService $dashboardService
    ) {}

    /**
     * Retrieve showroom analytics for the vendor portal over a given period.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getAnalytics(User $user, array $filters = []): array
    {
        $showroom = $this->showroomService->getShowroom($user);
        $showroom->loadMissing('activeContract');

        [$startDate, $endDate, $prevStartDate, $prevEndDate, $periodKey] = $this->dashboardService->resolveDateRanges($filters);

        $contract = $showroom->activeContract;
        $totalRooms = $showroom->rooms()->count();
        $totalPackages = $showroom->packages()->count();
        $maxRooms = (int) ($contract?->max_rooms ?? 0);
        $maxPackages = (int) ($contract?->max_packages ?? 0);

        $ownerId = (int) ($user->manager_id ?? $user->id);
        $teamCount = User::query()
            ->where('role', UserScope::VENDOR)
            ->where(function ($q) use ($ownerId): void {
                $q->where('id', $ownerId)->orWhere('manager_id', $ownerId);
            })
            ->count();

        $approvedReviews = $showroom->reviews()->where('status', ReviewStatus::APPROVED->value);
        $approvedCount = (clone $approvedReviews)->count();
        $ratingAvg = $approvedCount > 0 ? round((float) ((clone $approvedReviews)->avg('rating') ?? 0), 2) : 0.0;

        $ratingDistribution = [];
        for ($stars = 5; $stars >= 1; $stars--) {
            $count = (clone $approvedReviews)->where('rating', $stars)->count();
            $ratingDistribution[] = [
                'stars' => $stars,
                'count' => $count,
                'percentage' => $approvedCount > 0 ? round(($count / $approvedCount) * 100, 1) : 0.0,
            ];
        }

        $periodPromotions = $showroom->promotions()->whereBetween('created_at', [$startDate, $endDate]);

        $topRooms = $showroom->rooms()
            ->with(['primaryImage'])
            ->withCount([
                'reviews as approved_reviews_count' => fn ($q) => $q->where('status', ReviewStatus::APPROVED->value),
                'favoritedBy as favorites_count',
            ])
            ->withAvg([
                'reviews as rating_avg' => fn ($q) => $q->where('status', ReviewStatus::APPROVED->value),
            ], 'rating')
            ->orderByDesc('favorites_count')
            ->orderByDesc('approved_reviews_count')
            ->limit(5)
            ->get()
            ->map(static fn (Room $room): array => [
                'id' => (int) $room->id,
                'name' => $room->name,
                'sku' => $room->sku,
                'image' => MediaUrl::from($room->primaryImage?->image_path),
                'finalPrice' => $room->finalPrice(),
                'favoritesCount' => (int) ($room->favorites_count ?? 0),
                'reviewsCount' => (int) ($room->approved_reviews_count ?? 0),
                'ratingAvg' => $room->rating_avg !== null ? round((float) $room->rating_avg, 2) : 0.0,
            ])
            ->values()
            ->all();

        return [
            'period' => [
                'key' => $periodKey,
                'startDate' => $startDate->toDateString(),
                'endDate' => $endDate->toDateString(),
                'previousStartDate' => $prevStartDate->toDateString(),
                'previousEndDate' => $prevEndDate->toDateString(),
            ],
            'quota' => [
                'rooms' => [
                    'used' => $totalRooms,
                    'max' => $maxRooms,
                    'percentage' => $maxRooms > 0 ? round(($totalRooms / $maxRooms) * 100, 1) : 0.0,
                ],
                'packages' => [
                    'used' => $totalPackages,
                    'max' => $maxPackages,
                    'percentage' => $maxPackages > 0 ? round(($totalPackages / $maxPackages) * 100, 1) : 0.0,
                ],
                'teamMembers' => [
                    'used' => $teamCount,
                    'max' => 10,
                ],
            ],
            'catalogSummary' => [
                'roomsTotal' => $totalRooms,
                'roomsPublished' => $showroom->rooms()->where('status', RoomStatus::PUBLISHED->value)->count(),
                'roomsDraft' => $showroom->rooms()->where('status', RoomStatus::DRAFT->value)->count(),
                'roomsAvailable' => $showroom->rooms()->where('availability_status', RoomAvailabilityStatus::AVAILABLE->value)->count(),
                'packagesTotal' => $totalPackages,
                'packagesPublished' => $showroom->packages()->where('status', PackageStatus::PUBLISHED->value)->count(),
                'averageRoomPrice' => $totalRooms > 0 ? round((float) ($showroom->rooms()->avg('price') ?? 0), 2) : 0.0,
            ],
            'reviewsAnalytics' => [
                'totalApproved' => $approvedCount,
                'pendingModeration' => $showroom->reviews()->where('status', ReviewStatus::PENDING->value)->count(),
                'repliedCount' => $showroom->reviews()->whereHas('reply')->count(),
                'unrepliedCount' => $showroom->reviews()->whereDoesntHave('reply')->count(),
                'averageRating' => $ratingAvg,
                'ratingDistribution' => $ratingDistribution,
            ],
            'promotionsAnalytics' => [
                'totalInPeriod' => (clone $periodPromotions)->count(),
                'activeCount' => $showroom->promotions()->where('status', PromotionStatus::ACTIVE->value)->count(),
                'pendingCount' => $showroom->promotions()->where('status', PromotionStatus::PENDING->value)->count(),
                'totalSpent' => (float) (clone $periodPromotions)
                    ->whereIn('status', [PromotionStatus::APPROVED->value, PromotionStatus::ACTIVE->value, PromotionStatus::EXPIRED->value])
                    ->sum('total_amount'),
            ],
            'topRooms' => $topRooms,
        ];
    }
}
