<?php

namespace App\Services\V1\Client;

use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Http\Resources\V1\Client\ClientPackageCardResource;
use App\Http\Resources\V1\Client\ClientPackageDetailResource;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Showroom;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientPackageService
{
    private const DEFAULT_PER_PAGE = 6;

    private const RELATED_PACKAGES_LIMIT = 3;

    public function publicQuery(): Builder
    {
        $now = now();

        return Package::published()
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->with([
                'showroom.activeVerification',
                'showroom.mainBranch',
                'rooms' => fn ($q) => $q
                    ->where('status', RoomStatus::PUBLISHED)
                    ->with(['category', 'components']),
                'promotions' => fn ($q) => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
            ])
            ->withExists([
                'promotions as is_promoted_order' => fn (Builder $q): Builder => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
            ])
            ->withCount([
                'rooms as rooms_count' => fn (Builder $q): Builder => $q->where('status', RoomStatus::PUBLISHED),
            ]);
    }

    /**
     * @return Collection<int, Package>
     */
    public function getFeatured(int $limit = 3): Collection
    {
        return $this->publicQuery()
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function searchQuery(?string $keyword, ?int $categoryId): Builder
    {
        $query = $this->publicQuery();

        if ($categoryId !== null) {
            $query->whereHas('rooms', fn (Builder $rq): Builder => $rq
                ->where('status', RoomStatus::PUBLISHED)
                ->where('category_id', $categoryId));
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sku', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhereHas('showroom', fn (Builder $sq): Builder => $sq->where('name', 'like', "%{$keyword}%"));
            });
        }

        return $query
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    /**
     * List published furnishing packages with budget ranges, showroom filters, AND category matching, and sorting.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    /**
     * Retrieve package catalog filter options and preset ranges.
     *
     * @return array{
     *     showrooms: array<int, array{id: int, name: string, packagesCount: int}>,
     *     categories: array<int, array{id: int, name: string, packagesCount: int}>
     * }
     */
    public function getFilterOptions(?Builder $baseQuery = null): array
    {
        $baseQuery ??= $this->publicQuery();

        $availableShowrooms = Showroom::query()
            ->whereIn('id', (clone $baseQuery)->select('showrooms_id'))
            ->withCount([
                'packages as packages_count' => fn (Builder $pq): Builder => $pq->where('status', PackageStatus::PUBLISHED),
            ])
            ->orderByDesc('packages_count')
            ->orderBy('name')
            ->get()
            ->map(static fn (Showroom $showroom): array => [
                'id' => (int) $showroom->id,
                'name' => $showroom->name,
                'packagesCount' => (int) ($showroom->packages_count ?? 0),
            ])
            ->values()
            ->all();

        $categoryCollection = Category::active()
            ->whereHas('rooms', fn (Builder $rq): Builder => $rq
                ->where('status', RoomStatus::PUBLISHED)
                ->whereHas('packages', fn (Builder $pq): Builder => $pq
                    ->where('status', PackageStatus::PUBLISHED)
                    ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE))))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categoryPackageCounts = $categoryCollection->isEmpty()
            ? collect()
            : DB::table('package_rooms')
                ->join('packages', 'packages.id', '=', 'package_rooms.packages_id')
                ->join('rooms', 'rooms.id', '=', 'package_rooms.rooms_id')
                ->join('showrooms', 'showrooms.id', '=', 'packages.showrooms_id')
                ->where('packages.status', PackageStatus::PUBLISHED->value)
                ->where('rooms.status', RoomStatus::PUBLISHED->value)
                ->where('showrooms.status', ShowroomStatus::ACTIVE->value)
                ->whereIn('rooms.category_id', $categoryCollection->pluck('id')->all())
                ->groupBy('rooms.category_id')
                ->select('rooms.category_id', DB::raw('COUNT(DISTINCT packages.id) as packages_count'))
                ->pluck('packages_count', 'rooms.category_id');

        $availableCategories = $categoryCollection
            ->map(static fn (Category $category): array => [
                'id' => (int) $category->id,
                'name' => $category->localizedName(),
                'packagesCount' => (int) ($categoryPackageCounts->get($category->id) ?? 0),
            ])
            ->values()
            ->all();

        return [
            'showrooms' => $availableShowrooms,
            'categories' => $availableCategories,
        ];
    }

    /**
     * Retrieve package filters formatted for the dedicated filters endpoint.
     *
     * @return array{
     *     showrooms: array<int, array{id: int, name: string, packagesCount: int}>,
     *     categories: array<int, array{id: int, name: string, packagesCount: int}>,
     *     budgetRanges: array<int, string>,
     *     roomsCounts: array<int, string>
     * }
     */
    public function getMobileFilters(): array
    {
        return [
            ...$this->getFilterOptions(),
            'budgetRanges' => ['all', 'under_100k', '100k_150k', '150k_200k', '200k_300k', 'over_300k'],
            'roomsCounts' => ['all', '3', '4', '5', '6+'],
        ];
    }

    /**
     * List published furnishing packages with budget ranges, showroom filters, AND category matching, and sorting.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listPackages(array $filters = []): array
    {
        $baseQuery = $this->publicQuery();
        $filterOptions = $this->getFilterOptions($baseQuery);

        $query = (clone $baseQuery)->with([
            'rooms' => fn ($q) => $q
                ->where('status', RoomStatus::PUBLISHED)
                ->with(['category', 'components', 'primaryImage', 'images']),
        ]);

        $this->applyBudgetFilter($query, $filters);

        if (! empty($filters['showroomIds']) && is_array($filters['showroomIds'])) {
            $query->whereIn('showrooms_id', array_values(array_map('intval', $filters['showroomIds'])));
        }

        if (! empty($filters['categoryIds']) && is_array($filters['categoryIds'])) {
            foreach (array_values(array_unique(array_map('intval', $filters['categoryIds']))) as $categoryId) {
                $query->whereHas('rooms', fn (Builder $rq): Builder => $rq
                    ->where('status', RoomStatus::PUBLISHED)
                    ->where('category_id', $categoryId));
            }
        }

        $roomsFilter = (string) ($filters['roomsCount'] ?? 'all');
        if (in_array($roomsFilter, ['3', '4', '5'], true)) {
            $query->whereHas('rooms', fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED), '=', (int) $roomsFilter);
        } elseif ($roomsFilter === '6+') {
            $query->whereHas('rooms', fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED), '>=', 6);
        }

        $material = isset($filters['material']) ? trim((string) $filters['material']) : null;
        if ($material !== null && $material !== '') {
            $query->whereHas('rooms', fn (Builder $rq): Builder => $rq
                ->where('status', RoomStatus::PUBLISHED)
                ->whereHas('components', fn (Builder $cq): Builder => $cq
                    ->where('name', 'like', "%{$material}%")
                    ->orWhere('description', 'like', "%{$material}%")
                    ->orWhereHas('attributes', fn (Builder $aq): Builder => $aq
                        ->where('value', 'like', "%{$material}%")
                        ->orWhere('name', 'like', "%{$material}%"))));
        }

        $featuredCandidate = (clone $query)
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        $this->applySort($query, (string) ($filters['sort'] ?? 'most_savings'));

        $perPage = (int) ($filters['perPage'] ?? self::DEFAULT_PER_PAGE);
        $paginator = $query->paginate($perPage);

        return [
            'filters' => $filterOptions,
            'featuredPackage' => $featuredCandidate
                ? (new ClientPackageCardResource($featuredCandidate))->resolve()
                : null,
            'items' => ClientPackageCardResource::collection($paginator->items())->resolve(),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Retrieve full package breakdown including rooms, components, showroom summary, FAQs, and related packages.
     *
     * @return array<string, mixed>
     *
     * @throws NotFoundHttpException
     */
    public function getPackageDetails(int $packageId): array
    {
        $now = now();

        $package = Package::published()
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->with([
                'promotions' => fn ($q) => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
                'showroom' => fn ($sq) => $sq
                    ->with(['activeVerification', 'mainBranch'])
                    ->withCount([
                        'branches as branches_count' => fn (Builder $bq): Builder => $bq->where('is_active', true),
                        'rooms as rooms_count' => fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED),
                        'reviews as approved_reviews_count' => fn (Builder $rvq): Builder => $rvq->where('status', ReviewStatus::APPROVED),
                    ])
                    ->withAvg([
                        'reviews as approved_reviews_avg' => fn (Builder $rvq): Builder => $rvq->where('status', ReviewStatus::APPROVED),
                    ], 'rating'),
                'rooms' => fn ($rq) => $rq
                    ->where('status', RoomStatus::PUBLISHED)
                    ->with(['category', 'primaryImage', 'images', 'components', 'components.attributes']),
            ])
            ->find($packageId);

        if (! $package) {
            throw new NotFoundHttpException(__('client/package.errors.not_found'));
        }

        $faqs = Faq::active()
            ->whereHas('category', fn (Builder $cq): Builder => $cq->active()->where('slug', 'packages'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Faq $faq): array => [
                'id' => (int) $faq->id,
                'question' => $faq->localizedQuestion(),
                'answer' => $faq->localizedAnswer(),
            ])
            ->values()
            ->all();

        $relatedPackages = $this->publicQuery()
            ->whereKeyNot($package->id)
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(self::RELATED_PACKAGES_LIMIT)
            ->get();

        $package->setAttribute('package_faqs', $faqs);
        $package->setAttribute('related_packages', ClientPackageCardResource::collection($relatedPackages)->resolve());

        return (new ClientPackageDetailResource($package))->resolve();
    }

    /**
     * Filter packages by custom min/max budget or predefined budget range.
     *
     * @param  array<string, mixed>  $filters
     */
    private function applyBudgetFilter(Builder $query, array $filters): void
    {
        $publishedStatus = RoomStatus::PUBLISHED->value;
        $priceSql = $this->effectivePriceSql();

        $hasCustomMin = isset($filters['budgetMin']) && $filters['budgetMin'] !== '';
        $hasCustomMax = isset($filters['budgetMax']) && $filters['budgetMax'] !== '';

        if ($hasCustomMin || $hasCustomMax) {
            if ($hasCustomMin) {
                $query->whereRaw("{$priceSql} >= ?", [$publishedStatus, (float) $filters['budgetMin']]);
            }

            if ($hasCustomMax) {
                $query->whereRaw("{$priceSql} <= ?", [$publishedStatus, (float) $filters['budgetMax']]);
            }

            return;
        }

        $range = (string) ($filters['budgetRange'] ?? 'all');

        match ($range) {
            'under_100k' => $query->whereRaw("{$priceSql} <= ?", [$publishedStatus, 100000]),
            '100k_150k' => $query->whereRaw("{$priceSql} BETWEEN ? AND ?", [$publishedStatus, 100000, 150000]),
            '150k_200k' => $query->whereRaw("{$priceSql} BETWEEN ? AND ?", [$publishedStatus, 150000, 200000]),
            '200k_300k' => $query->whereRaw("{$priceSql} BETWEEN ? AND ?", [$publishedStatus, 200000, 300000]),
            'over_300k' => $query->whereRaw("{$priceSql} >= ?", [$publishedStatus, 300000]),
            default => null,
        };
    }

    /**
     * Apply sort order to the packages query.
     */
    private function applySort(Builder $query, string $sort): void
    {
        $publishedStatus = RoomStatus::PUBLISHED->value;
        $priceSql = $this->effectivePriceSql();
        $originalSql = $this->originalPriceSql();
        $savingsSql = "CASE
            WHEN packages.price IS NOT NULL AND ({$originalSql}) > packages.price
                THEN ({$originalSql}) - packages.price
            ELSE 0
        END";

        match ($sort) {
            'recommended' => $query
                ->orderByDesc('is_promoted_order')
                ->orderByRaw("{$savingsSql} DESC", [$publishedStatus, $publishedStatus])
                ->orderByDesc('packages.published_at')
                ->orderByDesc('packages.id'),
            'price_asc' => $query->orderByRaw("{$priceSql} ASC", [$publishedStatus])->orderByDesc('packages.id'),
            'price_desc' => $query->orderByRaw("{$priceSql} DESC", [$publishedStatus])->orderByDesc('packages.id'),
            'latest' => $query->orderByDesc('packages.published_at')->orderByDesc('packages.id'),
            default => $query
                ->orderByRaw("{$savingsSql} DESC", [$publishedStatus, $publishedStatus])
                ->orderByDesc('is_promoted_order')
                ->orderByDesc('packages.id'),
        };
    }

    private function originalPriceSql(): string
    {
        return '(SELECT COALESCE(SUM(r.price), 0) FROM package_rooms pr INNER JOIN rooms r ON r.id = pr.rooms_id WHERE pr.packages_id = packages.id AND r.status = ?)';
    }

    private function effectivePriceSql(): string
    {
        return 'COALESCE(packages.price, '.$this->originalPriceSql().')';
    }
}
