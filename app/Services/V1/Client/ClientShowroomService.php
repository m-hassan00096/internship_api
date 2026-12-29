<?php

namespace App\Services\V1\Client;

use App\Enums\HttpStatusCode;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\ClientShowroomException;
use App\Http\Resources\V1\Client\ClientCollectionResource;
use App\Http\Resources\V1\Client\ClientPackageCardResource;
use App\Http\Resources\V1\Client\ClientRoomCardResource;
use App\Http\Resources\V1\Client\ClientShowroomDetailResource;
use App\Http\Resources\V1\Client\ClientShowroomDirectoryResource;
use App\Models\Category;
use App\Models\Review;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientShowroomService
{
    private const DEFAULT_DIRECTORY_PER_PAGE = 9;

    public function __construct(
        private ClientRoomService $roomService,
        private ClientPackageService $packageService,
        private ClientReviewService $reviewService
    ) {}

    public function publicQuery(): Builder
    {
        $now = now();

        return Showroom::where('status', ShowroomStatus::ACTIVE)
            ->with(['activeVerification', 'mainBranch'])
            ->withExists([
                'verifications as is_verified_order' => fn (Builder $q): Builder => $q
                    ->where('status', VerificationStatus::APPROVED)
                    ->where('start_at', '<=', $now)
                    ->where('end_at', '>=', $now),
                'directPromotions as is_promoted_order' => fn (Builder $q): Builder => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
            ])
            ->withCount([
                'rooms as rooms_count' => fn (Builder $q): Builder => $q->where('status', RoomStatus::PUBLISHED),
                'packages as packages_count' => fn (Builder $q): Builder => $q->where('status', PackageStatus::PUBLISHED),
                'reviews as reviews_count' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED),
            ])
            ->withAvg([
                'reviews as reviews_avg' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED),
            ], 'rating');
    }

    /**
     * @return Collection<int, Showroom>
     */
    public function getFeatured(int $limit = 4): Collection
    {
        return $this->publicQuery()
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('is_verified_order')
            ->orderByDesc('reviews_avg')
            ->orderByDesc('rooms_count')
            ->orderBy('id')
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
                    ->orWhere('slug', 'like', "%{$keyword}%")
                    ->orWhere('bio', 'like', "%{$keyword}%")
                    ->orWhereHas('branches', fn (Builder $bq): Builder => $bq
                        ->where('is_active', true)
                        ->where(function (Builder $sub) use ($keyword): void {
                            $sub->where('city', 'like', "%{$keyword}%")
                                ->orWhere('address', 'like', "%{$keyword}%");
                        }));
            });
        }

        return $query
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('is_verified_order')
            ->orderByDesc('reviews_avg')
            ->orderBy('id');
    }

    /**
     * List active showrooms with search, location, rating, verification, category filter, and sorting.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    /**
     * Retrieve directory filter options and total active showrooms count.
     *
     * @return array{
     *     totalShowroomsCount: int,
     *     cities: array<int, string>,
     *     categories: array<int, array{id: int, name: string}>
     * }
     */
    public function getFilterOptions(?Builder $baseQuery = null): array
    {
        $baseQuery ??= $this->publicQuery();

        $totalShowroomsCount = (clone $baseQuery)->count();

        $cities = ShowroomBranch::active()
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->values()
            ->all();

        $categories = Category::active()
            ->whereHas('rooms', fn (Builder $rq): Builder => $rq
                ->where('status', RoomStatus::PUBLISHED)
                ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE)))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Category $category): array => [
                'id' => (int) $category->id,
                'name' => $category->localizedName(),
            ])
            ->values()
            ->all();

        return [
            'totalShowroomsCount' => $totalShowroomsCount,
            'cities' => $cities,
            'categories' => $categories,
        ];
    }

    /**
     * List active showrooms with search, location, rating, verification, and sorting.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listShowrooms(array $filters = []): array
    {
        $baseQuery = $this->publicQuery();
        $filterOptions = $this->getFilterOptions($baseQuery);

        $query = clone $baseQuery;

        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;
        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%")
                    ->orWhereHas('branches', fn (Builder $bq): Builder => $bq
                        ->where('is_active', true)
                        ->where(function (Builder $sub) use ($search): void {
                            $sub->where('city', 'like', "%{$search}%")
                                ->orWhere('address', 'like', "%{$search}%");
                        }))
                    ->orWhereHas('rooms', fn (Builder $rq): Builder => $rq
                        ->where('status', RoomStatus::PUBLISHED)
                        ->where(function (Builder $sub) use ($search): void {
                            $sub->where('name', 'like', "%{$search}%")
                                ->orWhereHas('tags', fn (Builder $tq): Builder => $tq
                                    ->where('name->ar', 'like', "%{$search}%")
                                    ->orWhere('name->en', 'like', "%{$search}%"));
                        }));
            });
        }

        $city = isset($filters['city']) ? trim((string) $filters['city']) : null;
        $area = isset($filters['area']) ? trim((string) $filters['area']) : null;

        if (($city !== null && $city !== '') || ($area !== null && $area !== '')) {
            $query->whereHas('branches', function (Builder $bq) use ($city, $area): void {
                $bq->where('is_active', true);

                if ($city !== null && $city !== '') {
                    $bq->where('city', 'like', "%{$city}%");
                }

                if ($area !== null && $area !== '') {
                    $bq->where(function (Builder $sub) use ($area): void {
                        $sub->where('address', 'like', "%{$area}%")
                            ->orWhere('name', 'like', "%{$area}%");
                    });
                }
            });
        }

        if (isset($filters['minRating']) && $filters['minRating'] !== '') {
            $query->whereRaw(
                'COALESCE((SELECT AVG(rating) FROM reviews WHERE reviews.showrooms_id = showrooms.id AND reviews.status = ?), 0) >= CAST(? AS DECIMAL(4,2))',
                [ReviewStatus::APPROVED->value, (float) $filters['minRating']]
            );
        }

        if (! empty($filters['verifiedOnly'])) {
            $now = now();
            $query->whereHas('verifications', fn (Builder $vq): Builder => $vq
                ->where('status', VerificationStatus::APPROVED)
                ->where('start_at', '<=', $now)
                ->where('end_at', '>=', $now));
        }

        if (! empty($filters['categoryId'])) {
            $categoryId = (int) $filters['categoryId'];
            $query->whereHas('rooms', fn (Builder $rq): Builder => $rq
                ->where('status', RoomStatus::PUBLISHED)
                ->where('category_id', $categoryId));
        }

        match ((string) ($filters['sort'] ?? 'rating_desc')) {
            'most_rooms' => $query->orderByDesc('rooms_count')->orderByDesc('is_verified_order')->orderBy('showrooms.id'),
            'latest' => $query->orderByDesc('showrooms.created_at')->orderByDesc('showrooms.id'),
            default => $query
                ->orderByDesc('reviews_avg')
                ->orderByDesc('is_promoted_order')
                ->orderByDesc('is_verified_order')
                ->orderByDesc('rooms_count')
                ->orderBy('showrooms.id'),
        };

        $perPage = (int) ($filters['perPage'] ?? self::DEFAULT_DIRECTORY_PER_PAGE);
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items());
        $this->attachCategoriesCount($items);

        return [
            'totalShowroomsCount' => $filterOptions['totalShowroomsCount'],
            'filters' => [
                'cities' => $filterOptions['cities'],
                'categories' => $filterOptions['categories'],
            ],
            'items' => ClientShowroomDirectoryResource::collection($items)->resolve(),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Build full portfolio overview for a single active showroom resolved by slug or id.
     *
     * @return array<string, mixed>
     *
     * @throws NotFoundHttpException
     */
    public function getShowroomPortfolio(string $slugOrId): array
    {
        $showroom = $this->findActiveShowroomOrFail($slugOrId, withBranches: true);

        $this->attachCategoriesCount(collect([$showroom]));

        $packages = $this->packageService->publicQuery()
            ->where('showrooms_id', $showroom->id)
            ->with([
                'rooms' => fn ($rq) => $rq
                    ->where('status', RoomStatus::PUBLISHED)
                    ->with(['category', 'components', 'primaryImage', 'images']),
            ])
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $rooms = $this->roomService->publicQuery()
            ->where('showrooms_id', $showroom->id)
            ->with(['components'])
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('reviews_avg')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $tagsQuery = Tag::active()
            ->whereHas('rooms', fn (Builder $rq): Builder => $rq
                ->where('status', RoomStatus::PUBLISHED)
                ->where('showrooms_id', $showroom->id))
            ->withCount([
                'rooms as rooms_count' => fn (Builder $rq): Builder => $rq
                    ->where('status', RoomStatus::PUBLISHED)
                    ->where('showrooms_id', $showroom->id),
            ])
            ->orderByDesc('rooms_count')
            ->orderBy('sort_order');

        $tags = (clone $tagsQuery)
            ->limit(8)
            ->get();

        $collections = (clone $tagsQuery)
            ->with([
                'rooms' => fn ($rq) => $rq
                    ->where('status', RoomStatus::PUBLISHED)
                    ->where('showrooms_id', $showroom->id)
                    ->with(['primaryImage', 'images', 'showroom'])
                    ->limit(3),
            ])
            ->limit(3)
            ->get();

        $approvedReviewsQuery = Review::approved()
            ->where('showrooms_id', $showroom->id);

        $reviews = (clone $approvedReviewsQuery)
            ->with([
                'user',
                'reply' => fn ($q) => $q->where('status', ReviewStatus::APPROVED),
            ])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $ratingBreakdown = $this->reviewService->buildRatingBreakdown($approvedReviewsQuery);
        $currentClient = $this->reviewService->resolveCurrentClient();
        $myReview = $currentClient
            ? Review::query()
                ->where('user_id', $currentClient->id)
                ->where('reviewable_type', 'showroom')
                ->where('reviewable_id', $showroom->id)
                ->first()
            : null;

        $showroom->setAttribute('portfolio_tags', $tags->map(static fn (Tag $tag): array => [
            'id' => (int) $tag->id,
            'name' => $tag->localizedName(),
            'slug' => $tag->slug,
        ])->values()->all());
        $showroom->setAttribute('portfolio_packages', ClientPackageCardResource::collection($packages)->resolve());
        $showroom->setAttribute('portfolio_rooms', ClientRoomCardResource::collection($rooms)->resolve());
        $showroom->setAttribute('portfolio_collections', ClientCollectionResource::collection($collections)->resolve());
        $showroom->setAttribute('portfolio_reviews', $reviews);
        $showroom->setAttribute('rating_breakdown', $ratingBreakdown);
        $showroom->setAttribute('my_review', $this->reviewService->formatMyReview($myReview));

        return (new ClientShowroomDetailResource($showroom))->resolve();
    }

    /**
     * Submit a client review for an active showroom (pending moderation).
     *
     * @param  array{rating: int|numeric, comment: string}  $data
     * @return array{id: int, rating: int, comment: string, status: int}
     *
     * @throws NotFoundHttpException
     * @throws ClientShowroomException
     */
    public function storeReview(User $user, string $slugOrId, array $data): array
    {
        $showroom = $this->findActiveShowroomOrFail($slugOrId);

        $alreadyReviewed = Review::query()
            ->where('user_id', $user->id)
            ->where('reviewable_type', 'showroom')
            ->where('reviewable_id', $showroom->id)
            ->exists();

        if ($alreadyReviewed) {
            throw new ClientShowroomException(
                __('client/showroom.errors.already_reviewed'),
                HttpStatusCode::CONFLICT
            );
        }

        $review = Review::query()->create([
            'user_id' => $user->id,
            'showrooms_id' => $showroom->id,
            'reviewable_type' => 'showroom',
            'reviewable_id' => $showroom->id,
            'rating' => (int) $data['rating'],
            'comment' => trim((string) $data['comment']),
            'status' => ReviewStatus::PENDING,
        ]);

        return [
            'id' => (int) $review->id,
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'status' => ReviewStatus::PENDING->value,
        ];
    }

    /**
     * Resolve an active showroom by slug or numeric ID.
     *
     * @throws NotFoundHttpException
     */
    private function findActiveShowroomOrFail(string $slugOrId, bool $withBranches = false): Showroom
    {
        $query = $this->publicQuery();

        if ($withBranches) {
            $query->with(['branches' => fn ($bq) => $bq->where('is_active', true)]);
        }

        $showroom = ctype_digit($slugOrId)
            ? $query->whereKey((int) $slugOrId)->first()
            : $query->where('slug', $slugOrId)->first();

        if (! $showroom) {
            throw new NotFoundHttpException(__('client/showroom.errors.not_found'));
        }

        return $showroom;
    }

    /**
     * Batch-attach distinct published categories count per showroom without N+1 queries.
     *
     * @param  Collection<int, Showroom>  $showrooms
     */
    private function attachCategoriesCount(Collection $showrooms): void
    {
        $showroomIds = $showrooms->pluck('id')->all();

        if (empty($showroomIds)) {
            return;
        }

        $counts = DB::table('rooms')
            ->whereIn('showrooms_id', $showroomIds)
            ->where('status', RoomStatus::PUBLISHED->value)
            ->whereNotNull('category_id')
            ->groupBy('showrooms_id')
            ->select('showrooms_id', DB::raw('COUNT(DISTINCT category_id) as categories_count'))
            ->pluck('categories_count', 'showrooms_id');

        foreach ($showrooms as $showroom) {
            $showroom->setAttribute('categories_count', (int) ($counts->get($showroom->id) ?? 0));
        }
    }
}
