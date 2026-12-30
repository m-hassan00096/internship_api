<?php

namespace App\Services\V1\Admin;

use App\Enums\ContractStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomContract;
use App\Models\ShowroomVerification;
use App\Models\User;
use Illuminate\Support\Carbon;

class AdminDashboardService
{
    /**
     * Get aggregated dashboard metrics, charts, commercial KPIs, and tables.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboard(array $filters = []): array
    {
        [$startDate, $endDate, $prevStartDate, $prevEndDate, $periodKey] = $this->resolveDateRanges($filters);

        return [
            'period' => [
                'key' => $periodKey,
                'startDate' => $startDate->toDateString(),
                'endDate' => $endDate->toDateString(),
                'previousStartDate' => $prevStartDate->toDateString(),
                'previousEndDate' => $prevEndDate->toDateString(),
            ],
            'summary' => $this->getSummaryMetrics($startDate, $endDate, $prevStartDate, $prevEndDate),
            'activityChart' => $this->getActivityChart($startDate, $endDate),
            'commercial' => $this->getCommercialMetrics($startDate, $endDate),
            'topShowrooms' => $this->getTopShowrooms(),
            'expiringContracts' => $this->getExpiringContracts(),
        ];
    }

    /**
     * Resolve current and previous comparison date ranges.
     *
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon, 4: string}
     */
    public function resolveDateRanges(array $filters): array
    {
        $period = $filters['period'] ?? 'this_month';

        switch ($period) {
            case 'today':
                $startDate = Carbon::now()->startOfDay();
                $endDate = Carbon::now()->endOfDay();
                $prevStartDate = Carbon::yesterday()->startOfDay();
                $prevEndDate = Carbon::yesterday()->endOfDay();
                break;

            case 'last_7_days':
                $startDate = Carbon::now()->subDays(6)->startOfDay();
                $endDate = Carbon::now()->endOfDay();
                $prevStartDate = Carbon::now()->subDays(13)->startOfDay();
                $prevEndDate = Carbon::now()->subDays(7)->endOfDay();
                break;

            case 'last_3_months':
                $startDate = Carbon::now()->subMonths(2)->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $prevStartDate = Carbon::now()->subMonths(5)->startOfMonth();
                $prevEndDate = Carbon::now()->subMonths(3)->endOfMonth();
                break;

            case 'this_year':
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfYear();
                $prevStartDate = Carbon::now()->subYear()->startOfYear();
                $prevEndDate = Carbon::now()->subYear()->endOfYear();
                break;

            case 'custom':
                $startDate = Carbon::parse($filters['startDate'])->startOfDay();
                $endDate = Carbon::parse($filters['endDate'])->endOfDay();
                $days = max(1, (int) $startDate->diffInDays($endDate) + 1);
                $prevStartDate = (clone $startDate)->subDays($days);
                $prevEndDate = (clone $startDate)->subSecond();
                break;

            case 'this_month':
            default:
                $period = 'this_month';
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $prevStartDate = Carbon::now()->subMonth()->startOfMonth();
                $prevEndDate = Carbon::now()->subMonth()->endOfMonth();
                break;
        }

        return [$startDate, $endDate, $prevStartDate, $prevEndDate, $period];
    }

    /**
     * Compute top 6 period summary metrics with growth comparison.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getSummaryMetrics(Carbon $s, Carbon $e, Carbon $ps, Carbon $pe): array
    {
        $newUsers = User::where('role', UserScope::CLIENT)->whereBetween('created_at', [$s, $e])->count();
        $prevUsers = User::where('role', UserScope::CLIENT)->whereBetween('created_at', [$ps, $pe])->count();

        $newShowrooms = Showroom::whereBetween('created_at', [$s, $e])->count();
        $prevShowrooms = Showroom::whereBetween('created_at', [$ps, $pe])->count();

        $publishedRooms = Room::whereBetween('created_at', [$s, $e])->count();
        $prevRooms = Room::whereBetween('created_at', [$ps, $pe])->count();

        $publishedPackages = Package::whereBetween('created_at', [$s, $e])->count();
        $prevPackages = Package::whereBetween('created_at', [$ps, $pe])->count();

        $publishedReviews = Review::whereBetween('created_at', [$s, $e])->count();
        $prevReviews = Review::whereBetween('created_at', [$ps, $pe])->count();

        $startedPromotions = Promotion::whereBetween('starts_at', [$s, $e])->count();
        $prevPromotions = Promotion::whereBetween('starts_at', [$ps, $pe])->count();

        return [
            'newUsers' => $this->formatGrowth($newUsers, $prevUsers),
            'newShowrooms' => $this->formatGrowth($newShowrooms, $prevShowrooms),
            'publishedRooms' => $this->formatGrowth($publishedRooms, $prevRooms),
            'publishedPackages' => $this->formatGrowth($publishedPackages, $prevPackages),
            'publishedReviews' => $this->formatGrowth($publishedReviews, $prevReviews),
            'startedPromotions' => $this->formatGrowth($startedPromotions, $prevPromotions),
        ];
    }

    /**
     * Helper to compute growth percentage, diff count, and trend.
     *
     * @return array<string, mixed>
     */
    private function formatGrowth(int $current, int $previous): array
    {
        $diff = $current - $previous;

        if ($previous > 0) {
            $percentage = round(($diff / $previous) * 100, 1);
        } else {
            $percentage = $current > 0 ? 100.0 : 0.0;
        }

        $trend = $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'stable');

        return [
            'value' => $current,
            'previousValue' => $previous,
            'growthPercentage' => $percentage,
            'growthCount' => $diff,
            'trend' => $trend,
        ];
    }

    /**
     * Compute activity chart split into 4 intervals over the selected period.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getActivityChart(Carbon $startDate, Carbon $endDate): array
    {
        $totalSeconds = max(1, $endDate->getTimestamp() - $startDate->getTimestamp());
        $intervalSeconds = (int) floor($totalSeconds / 4);

        $chart = [];

        for ($i = 0; $i < 4; $i++) {
            $segStart = (clone $startDate)->addSeconds($i * $intervalSeconds);
            $segEnd = ($i === 3)
                ? (clone $endDate)
                : (clone $startDate)->addSeconds(($i + 1) * $intervalSeconds)->subSecond();

            $weekNumber = $i + 1;

            $chart[] = [
                'week' => __('admin/dashboard.week', ['number' => $weekNumber]),
                'startDate' => $segStart->toDateString(),
                'endDate' => $segEnd->toDateString(),
                'newUsers' => User::where('role', UserScope::CLIENT)->whereBetween('created_at', [$segStart, $segEnd])->count(),
                'publishedRooms' => Room::whereBetween('created_at', [$segStart, $segEnd])->count(),
                'publishedPackages' => Package::whereBetween('created_at', [$segStart, $segEnd])->count(),
                'newShowrooms' => Showroom::whereBetween('created_at', [$segStart, $segEnd])->count(),
            ];
        }

        return $chart;
    }

    /**
     * Compute commercial performance metrics.
     *
     * @return array<string, mixed>
     */
    private function getCommercialMetrics(Carbon $startDate, Carbon $endDate): array
    {
        $contractsSum = (float) ShowroomContract::where('status', ContractStatus::ACTIVE)->sum('amount');
        $activeContractsCount = ShowroomContract::where('status', ContractStatus::ACTIVE)->count();

        $verificationsSum = (float) ShowroomVerification::where('status', VerificationStatus::APPROVED)->sum('total_amount');
        $verificationRequestsCount = ShowroomVerification::count();

        $promotionsSum = (float) Promotion::whereBetween('starts_at', [$startDate, $endDate])->sum('total_amount');
        $promotionsCount = Promotion::whereBetween('starts_at', [$startDate, $endDate])->count();

        $today = now()->toDateString();
        $soon = now()->addDays(30)->toDateString();

        $expiringContractsCount = ShowroomContract::where('status', ContractStatus::ACTIVE)
            ->whereBetween('end_at', [$today, $soon])
            ->count();

        return [
            'totalContractsValue' => $contractsSum,
            'activeContractsCount' => $activeContractsCount,
            'verificationServicesValue' => $verificationsSum,
            'verificationRequestsCount' => $verificationRequestsCount,
            'promotionsValue' => $promotionsSum,
            'promotionsCount' => $promotionsCount,
            'expiringContractsCount' => $expiringContractsCount,
        ];
    }

    /**
     * Get top 5 most active showrooms by published content.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getTopShowrooms(): array
    {
        return Showroom::query()
            ->with(['mainBranch'])
            ->withCount(['rooms', 'packages'])
            ->orderByRaw('(rooms_count + packages_count) DESC')
            ->take(5)
            ->get()
            ->map(function (Showroom $showroom): array {
                $roomsCount = (int) $showroom->rooms_count;
                $packagesCount = (int) $showroom->packages_count;

                return [
                    // 'id' => $showroom->id,
                    'name' => $showroom->name,
                    'slug' => $showroom->slug,
                    'city' => $showroom->mainBranch?->city ?? __('admin/dashboard.unspecified_city'),
                    'roomsCount' => $roomsCount,
                    'packagesCount' => $packagesCount,
                    'totalContent' => $roomsCount + $packagesCount,
                ];
            })
            ->all();
    }

    /**
     * Get top 5 contracts expiring soon or requiring renewal.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getExpiringContracts(): array
    {
        $past30 = now()->subDays(30)->toDateString();
        $future60 = now()->addDays(60)->toDateString();

        $contracts = ShowroomContract::query()
            ->with('showroom')
            ->where(function ($query) use ($past30, $future60): void {
                $query->whereBetween('end_at', [$past30, $future60])
                    ->orWhere('status', ContractStatus::EXPIRED);
            })
            ->orderBy('end_at', 'asc')
            ->take(5)
            ->get();

        if ($contracts->isEmpty()) {
            $contracts = ShowroomContract::query()
                ->with('showroom')
                ->orderBy('end_at', 'asc')
                ->take(5)
                ->get();
        }

        return $contracts->map(function (ShowroomContract $contract): array {
            $endAt = Carbon::parse($contract->end_at);
            $isExpired = $endAt->isPast() || $contract->status === ContractStatus::EXPIRED;
            $diffDays = (int) now()->startOfDay()->diffInDays($endAt->startOfDay(), false);

            $statusKey = $isExpired ? 'expired' : 'expiring_soon';
            $statusLabel = $isExpired
                ? __('admin/dashboard.contract_status.expired')
                : __('admin/dashboard.contract_status.expiring_soon');
            $badgeColor = $isExpired ? 'danger' : 'warning';

            $remainingDaysAbs = abs($diffDays);
            $remainingText = $isExpired
                ? __('admin/dashboard.expired_days_ago', ['days' => $remainingDaysAbs])
                : __('admin/dashboard.days_remaining', ['days' => $remainingDaysAbs]);

            return [
                // 'id' => $contract->id,
                'contractNumber' => $contract->contract_number,
                'showroomId' => $contract->showrooms_id,
                'showroomName' => $contract->showroom?->name ?? '',
                'endDate' => $contract->end_at?->toDateString() ?? $endAt->toDateString(),
                'daysRemaining' => $diffDays,
                'remainingText' => $remainingText,
                'status' => [
                    'key' => $statusKey,
                    'label' => $statusLabel,
                    'badgeColor' => $badgeColor,
                ],
            ];
        })->all();
    }
}
