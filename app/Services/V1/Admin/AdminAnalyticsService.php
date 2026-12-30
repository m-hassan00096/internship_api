<?php

namespace App\Services\V1\Admin;

use App\Enums\ContractStatus;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Category;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomContract;
use App\Models\ShowroomVerification;
use App\Models\User;
use App\Models\VendorRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AdminAnalyticsService
{
    public function __construct(
        private AdminDashboardService $dashboardService
    ) {}

    /**
     * Build comprehensive platform analytics and reports across the selected period.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getAnalytics(array $filters = []): array
    {
        [$startDate, $endDate, $prevStartDate, $prevEndDate, $periodKey] = $this->dashboardService->resolveDateRanges($filters);

        $contractsValue = (float) ShowroomContract::query()
            ->where('status', ContractStatus::ACTIVE->value)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('amount');

        $verificationsValue = (float) ShowroomVerification::query()
            ->where('status', VerificationStatus::APPROVED->value)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_amount');

        $promotionsValue = (float) Promotion::query()
            ->whereIn('status', [PromotionStatus::APPROVED->value, PromotionStatus::ACTIVE->value, PromotionStatus::EXPIRED->value])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_amount');

        $regCounts = VendorRegistration::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $registrationFunnel = array_map(
            static fn (RegistrationStatus $status): array => [
                'value' => $status->value,
                'name' => $status->name,
                'label' => $status->label(),
                'count' => (int) ($regCounts->get($status->value) ?? 0),
            ],
            RegistrationStatus::cases()
        );

        $categoryBreakdown = Category::query()
            ->where('is_active', true)
            ->withCount([
                'rooms as published_rooms_count' => fn (Builder $q): Builder => $q->where('status', RoomStatus::PUBLISHED->value),
            ])
            ->orderByDesc('published_rooms_count')
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (Category $cat): array => [
                'id' => (int) $cat->id,
                'name' => $cat->localizedName(),
                'publishedRoomsCount' => (int) ($cat->published_rooms_count ?? 0),
            ])
            ->values()
            ->all();

        $reviewsBase = Review::query()->whereBetween('created_at', [$startDate, $endDate]);
        $approvedAvg = (clone $reviewsBase)->where('status', ReviewStatus::APPROVED->value)->avg('rating');

        $topShowrooms = $this->getTopShowroomsReport();

        return [
            'period' => [
                'key' => $periodKey,
                'startDate' => $startDate->toDateString(),
                'endDate' => $endDate->toDateString(),
                'previousStartDate' => $prevStartDate->toDateString(),
                'previousEndDate' => $prevEndDate->toDateString(),
            ],
            'platformTotals' => [
                'clientsCount' => User::where('role', UserScope::CLIENT)->count(),
                'activeShowroomsCount' => Showroom::where('status', ShowroomStatus::ACTIVE->value)->count(),
                'publishedRoomsCount' => Room::where('status', RoomStatus::PUBLISHED->value)->count(),
                'publishedPackagesCount' => Package::where('status', PackageStatus::PUBLISHED->value)->count(),
            ],
            'revenueBreakdown' => [
                'contractsValue' => $contractsValue,
                'verificationsValue' => $verificationsValue,
                'promotionsValue' => $promotionsValue,
                'totalRevenue' => round($contractsValue + $verificationsValue + $promotionsValue, 2),
            ],
            'reviewsAnalytics' => [
                'total' => (clone $reviewsBase)->count(),
                'approved' => (clone $reviewsBase)->where('status', ReviewStatus::APPROVED->value)->count(),
                'pending' => (clone $reviewsBase)->where('status', ReviewStatus::PENDING->value)->count(),
                'rejected' => (clone $reviewsBase)->where('status', ReviewStatus::REJECTED->value)->count(),
                'hidden' => (clone $reviewsBase)->where('status', ReviewStatus::HIDDEN->value)->count(),
                'averageRating' => $approvedAvg !== null ? round((float) $approvedAvg, 2) : 0.0,
            ],
            'registrationFunnel' => $registrationFunnel,
            'categoryBreakdown' => $categoryBreakdown,
            'topShowrooms' => $topShowrooms,
        ];
    }

    /**
     * Get top showrooms metrics for analytics and CSV export.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTopShowroomsReport(int $limit = 10): array
    {
        /** @var Collection<int, Showroom> $showrooms */
        $showrooms = Showroom::query()
            ->withCount([
                'rooms as published_rooms_count' => fn (Builder $q): Builder => $q->where('status', RoomStatus::PUBLISHED->value),
                'packages as published_packages_count' => fn (Builder $q): Builder => $q->where('status', PackageStatus::PUBLISHED->value),
                'reviews as approved_reviews_count' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED->value),
            ])
            ->withAvg([
                'reviews as rating_avg' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED->value),
            ], 'rating')
            ->orderByDesc('published_rooms_count')
            ->limit($limit)
            ->get();

        return $showrooms->map(static fn (Showroom $showroom): array => [
            'id' => (int) $showroom->id,
            'name' => $showroom->name,
            'publishedRoomsCount' => (int) ($showroom->published_rooms_count ?? 0),
            'publishedPackagesCount' => (int) ($showroom->published_packages_count ?? 0),
            'approvedReviewsCount' => (int) ($showroom->approved_reviews_count ?? 0),
            'ratingAvg' => $showroom->rating_avg !== null ? round((float) $showroom->rating_avg, 2) : 0.0,
        ])->values()->all();
    }
}
