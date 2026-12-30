<?php

namespace App\Services\V1\Client;

use App\Enums\DiscountType;
use App\Enums\HttpStatusCode;
use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Exceptions\ClientRoomException;
use App\Http\Resources\V1\Client\ClientComparisonRoomResource;
use App\Http\Resources\V1\Client\ClientPackageCardResource;
use App\Http\Resources\V1\Client\ClientRoomCatalogResource;
use App\Http\Resources\V1\Client\ClientRoomDetailResource;
use App\Models\Category;
use App\Models\Review;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\ShowroomBranch;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientRoomService
{
    private const DEFAULT_CATALOG_PER_PAGE = 9;

    private const RELATED_ROOMS_LIMIT = 4;

    public function __construct(
        private ClientPackageService $packageService,
        private ClientReviewService $reviewService
    ) {}

    public function publicQuery(): Builder
    {
        $now = now();

        $query = Room::published()
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->with([
                'primaryImage',
                'images',
                'category',
                'showroom.activeVerification',
                'showroom.mainBranch',
                'promotions' => fn ($q) => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
            ])
            ->withCount([
                'reviews as reviews_count' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED),
            ])
            ->withAvg([
                'reviews as reviews_avg' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED),
            ], 'rating')
            ->withExists([
                'promotions as is_promoted_order' => fn (Builder $q): Builder => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
            ]);

        $user = Auth::guard('web')->user() ?? Auth::guard('sanctum')->user();

        if ($user instanceof User && $user->role === UserScope::CLIENT && $user->user_active === UserActive::ACTIVE) {
            $query->withExists([
                'favoritedBy as is_saved' => fn (Builder $q): Builder => $q->where('users.id', $user->id),
            ]);
        }

        return $query;
    }

    /**
     * Retrieve sidebar filter options with published room counts.
     *
     * @return array{
     *     totalShowroomsCount: int,
     *     totalRoomsCount: int,
     *     priceRange: array{min: float, max: float},
     *     categories: array<int, array{id: int, name: string, roomsCount: int}>,
     *     tags: array<int, array{id: int, name: string, slug: string, roomsCount: int}>,
     *     showrooms: array<int, array{id: int, name: string, roomsCount: int}>,
     *     cities: array<int, string>,
     *     areas: array<int, string>,
     *     availabilityStatuses: array<int, array{value: int, name: string, label: string, roomsCount: int}>
     * }
     */
    public function getCatalogFilters(): array
    {
        $filters = $this->buildCatalogFilterOptions();

        return [
            'totalShowroomsCount' => count($filters['showrooms']),
            ...$filters,
        ];
    }

    /**
     * List published rooms with sidebar filter counts, keyword/price/location/tag/material filters, and sorting.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listRooms(array $filters = []): array
    {
        $filterOptions = $this->buildCatalogFilterOptions();

        $query = $this->publicQuery()->with(['components']);

        $this->applyCatalogFilters($query, $filters);
        $this->applyCatalogSort($query, (string) ($filters['sort'] ?? 'recommended'));

        $perPage = (int) ($filters['perPage'] ?? self::DEFAULT_CATALOG_PER_PAGE);
        $paginator = $query->paginate($perPage);

        return [
            'totalShowroomsCount' => count($filterOptions['showrooms']),
            'filters' => $filterOptions,
            'items' => ClientRoomCatalogResource::collection($paginator->items())->resolve(),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Retrieve full specifications, gallery, showroom branches, packages, approved reviews, and related rooms.
     *
     * @return array<string, mixed>
     *
     * @throws NotFoundHttpException
     */
    public function getRoomDetails(int $roomId): array
    {
        $room = $this->publicQuery()
            ->with([
                'components.attributes',
                'tags' => fn ($q) => $q->where('is_active', true),
                'showroom' => fn ($sq) => $sq
                    ->with([
                        'activeVerification',
                        'mainBranch',
                        'branches' => fn ($bq) => $bq->where('is_active', true),
                    ])
                    ->withCount([
                        'reviews as approved_reviews_count' => fn (Builder $rvq): Builder => $rvq->where('status', ReviewStatus::APPROVED),
                    ])
                    ->withAvg([
                        'reviews as approved_reviews_avg' => fn (Builder $rvq): Builder => $rvq->where('status', ReviewStatus::APPROVED),
                    ], 'rating'),
            ])
            ->find($roomId);

        if (! $room) {
            throw new NotFoundHttpException(__('client/room.errors.not_found'));
        }

        $packages = $this->packageService->publicQuery()
            ->whereHas('rooms', fn (Builder $rq): Builder => $rq->where('rooms.id', $room->id))
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $approvedReviewsQuery = Review::query()
            ->where('reviewable_type', 'room')
            ->where('reviewable_id', $room->id)
            ->where('status', ReviewStatus::APPROVED);

        $reviews = (clone $approvedReviewsQuery)
            ->with([
                'user',
                'reply' => fn ($q) => $q->where('status', ReviewStatus::APPROVED),
            ])
            ->latest('id')
            ->get();

        $ratingBreakdown = $this->reviewService->buildRatingBreakdown($approvedReviewsQuery);
        $currentClient = $this->reviewService->resolveCurrentClient();
        $myReview = $currentClient
            ? Review::query()
                ->where('user_id', $currentClient->id)
                ->where('reviewable_type', 'room')
                ->where('reviewable_id', $room->id)
                ->first()
            : null;

        $relatedRooms = $this->publicQuery()
            ->with(['components'])
            ->where('rooms.id', '!=', $room->id)
            ->orderByRaw('CASE WHEN rooms.category_id = ? THEN 0 ELSE 1 END', [(int) $room->category_id])
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('reviews_avg')
            ->orderByDesc('rooms.id')
            ->limit(self::RELATED_ROOMS_LIMIT)
            ->get();

        $room->setAttribute('detail_packages', ClientPackageCardResource::collection($packages)->resolve());
        $room->setAttribute('room_reviews', $reviews);
        $room->setAttribute('rating_breakdown', $ratingBreakdown);
        $room->setAttribute('my_review', $this->reviewService->formatMyReview($myReview));
        $room->setAttribute('related_rooms', ClientRoomCatalogResource::collection($relatedRooms)->resolve());

        return (new ClientRoomDetailResource($room))->resolve();
    }

    /**
     * Submit a client review for a published room (pending moderation).
     *
     * @param  array{rating: int|numeric, comment: string}  $data
     * @return array{id: int, rating: int, comment: string, status: int}
     *
     * @throws NotFoundHttpException
     * @throws ClientRoomException
     */
    public function storeReview(User $user, int $roomId, array $data): array
    {
        $room = Room::published()
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->find($roomId);

        if (! $room) {
            throw new NotFoundHttpException(__('client/room.errors.not_found'));
        }

        $alreadyReviewed = Review::query()
            ->where('user_id', $user->id)
            ->where('reviewable_type', 'room')
            ->where('reviewable_id', $room->id)
            ->exists();

        if ($alreadyReviewed) {
            throw new ClientRoomException(
                __('client/room.errors.already_reviewed'),
                HttpStatusCode::CONFLICT
            );
        }

        $review = Review::query()->create([
            'user_id' => $user->id,
            'showrooms_id' => $room->showrooms_id,
            'reviewable_type' => 'room',
            'reviewable_id' => $room->id,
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
     * @return Collection<int, Room>
     */
    public function getFeatured(int $limit = 3): Collection
    {
        return $this->publicQuery()
            ->with(['components'])
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('reviews_avg')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Pick rooms (preferring distinct showrooms in the same category) for home comparison preview.
     *
     * @param  Collection<int, Room>  $featuredRooms
     * @return Collection<int, Room>
     */
    public function getComparisonPreview(Collection $featuredRooms, int $limit = 2): Collection
    {
        $preferredCategoryId = $featuredRooms->first()?->category_id;

        if ($preferredCategoryId !== null) {
            $sameCategory = $this->publicQuery()
                ->with(['components.attributes'])
                ->where('category_id', $preferredCategoryId)
                ->orderByDesc('reviews_avg')
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            $pickedFromCategory = $this->pickDistinctShowrooms($sameCategory, $limit);
            if ($pickedFromCategory->count() === $limit) {
                return $pickedFromCategory;
            }
        }

        $candidates = $this->publicQuery()
            ->with(['components.attributes'])
            ->orderByDesc('reviews_avg')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return $this->pickDistinctShowrooms($candidates, $limit);
    }

    public function searchQuery(?string $keyword, ?int $categoryId): Builder
    {
        $query = $this->publicQuery()->with(['components']);

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }

        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('sku', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhereHas('showroom', fn (Builder $sq): Builder => $sq->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('category', fn (Builder $cq): Builder => $cq
                        ->where('name->ar', 'like', "%{$keyword}%")
                        ->orWhere('name->en', 'like', "%{$keyword}%"))
                    ->orWhereHas('tags', fn (Builder $tq): Builder => $tq
                        ->where('name->ar', 'like', "%{$keyword}%")
                        ->orWhere('name->en', 'like', "%{$keyword}%"));
            });
        }

        return $query
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('reviews_avg')
            ->orderByDesc('id');
    }

    /**
     * Base query with eager loads needed for side-by-side room comparisons.
     */
    public function comparisonBaseQuery(): Builder
    {
        return $this->publicQuery()
            ->with([
                'components.attributes',
                'tags' => fn ($q) => $q->where('is_active', true),
                'packages' => fn ($q) => $q->where('status', PackageStatus::PUBLISHED),
                'showroom.branches' => fn ($q) => $q->where('is_active', true),
            ]);
    }

    /**
     * Load 1 to 4 published rooms of the same category in requested ID order.
     *
     * @param  array<int, int>  $roomIds
     * @return Collection<int, Room>
     *
     * @throws NotFoundHttpException
     * @throws ClientRoomException
     */
    public function loadComparisonRooms(array $roomIds): Collection
    {
        $ids = array_values(array_map('intval', $roomIds));

        $rooms = $this->comparisonBaseQuery()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($rooms->count() !== count($ids)) {
            throw new NotFoundHttpException(__('client/home.errors.rooms_not_available'));
        }

        if ($rooms->pluck('category_id')->unique()->count() > 1) {
            throw new ClientRoomException(
                __('client/home.errors.different_categories'),
                HttpStatusCode::VALIDATION_ERROR
            );
        }

        return collect($ids)->map(static fn (int $id): Room => $rooms->get($id))->values();
    }

    /**
     * Transform ordered comparison rooms into resource payloads with lowest-price flag.
     *
     * @param  Collection<int, Room>  $ordered
     * @return array<int, array<string, mixed>>
     */
    public function buildComparisonItems(Collection $ordered): array
    {
        if ($ordered->count() >= 2) {
            $lowestPrice = $ordered->min(static fn (Room $room): float => $room->finalPrice());

            $ordered->each(static function (Room $room) use ($lowestPrice): void {
                $room->setAttribute('is_lowest_price', $room->finalPrice() === $lowestPrice ? 1 : 0);
            });
        } else {
            $ordered->each(static function (Room $room): void {
                $room->setAttribute('is_lowest_price', 0);
            });
        }

        return ClientComparisonRoomResource::collection($ordered)->resolve();
    }

    /**
     * Compare 2 to 4 published rooms of the same category side by side.
     *
     * @param  array<int, int>  $roomIds
     * @return array<int, array<string, mixed>>
     */
    public function compareRooms(array $roomIds): array
    {
        return $this->buildComparisonItems($this->loadComparisonRooms($roomIds));
    }

    /**
     * Build sidebar filter options with published room counts.
     *
     * @return array{
     *     totalRoomsCount: int,
     *     priceRange: array{min: float, max: float},
     *     categories: array<int, array{id: int, name: string, roomsCount: int}>,
     *     tags: array<int, array{id: int, name: string, slug: string, roomsCount: int}>,
     *     showrooms: array<int, array{id: int, name: string, roomsCount: int}>,
     *     cities: array<int, string>,
     *     areas: array<int, string>,
     *     availabilityStatuses: array<int, array{value: int, name: string, label: string, roomsCount: int}>
     * }
     */
    private function buildCatalogFilterOptions(): array
    {
        $finalPriceExpr = $this->finalPriceExpression();

        $catalogStats = DB::table('rooms')
            ->join('showrooms', 'showrooms.id', '=', 'rooms.showrooms_id')
            ->where('rooms.status', RoomStatus::PUBLISHED->value)
            ->where('showrooms.status', ShowroomStatus::ACTIVE->value)
            ->selectRaw("COUNT(*) as total_rooms, MIN({$finalPriceExpr}) as min_price, MAX({$finalPriceExpr}) as max_price")
            ->first();

        $categories = Category::active()
            ->withPublishedRoomsCount()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Category $category): array => [
                'id' => (int) $category->id,
                'name' => $category->localizedName(),
                'roomsCount' => (int) ($category->rooms_count ?? 0),
            ])
            ->values()
            ->all();

        $tags = Tag::active()
            ->withCount([
                'rooms as rooms_count' => fn (Builder $rq): Builder => $rq
                    ->where('status', RoomStatus::PUBLISHED)
                    ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE)),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Tag $tag): array => [
                'id' => (int) $tag->id,
                'name' => $tag->localizedName(),
                'slug' => $tag->slug,
                'roomsCount' => (int) ($tag->rooms_count ?? 0),
            ])
            ->values()
            ->all();

        $showrooms = Showroom::query()
            ->where('status', ShowroomStatus::ACTIVE)
            ->withCount([
                'rooms as rooms_count' => fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED),
            ])
            ->whereHas('rooms', fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED))
            ->orderByDesc('rooms_count')
            ->orderBy('name')
            ->get()
            ->map(static fn (Showroom $showroom): array => [
                'id' => (int) $showroom->id,
                'name' => $showroom->name,
                'roomsCount' => (int) ($showroom->rooms_count ?? 0),
            ])
            ->values()
            ->all();

        $cities = ShowroomBranch::query()
            ->where('is_active', true)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->whereHas('showroom', fn (Builder $sq): Builder => $sq
                ->where('status', ShowroomStatus::ACTIVE)
                ->whereHas('rooms', fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED)))
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->values()
            ->all();

        $areas = ShowroomBranch::query()
            ->where('is_active', true)
            ->whereNotNull('address')
            ->where('address', '!=', '')
            ->whereHas('showroom', fn (Builder $sq): Builder => $sq
                ->where('status', ShowroomStatus::ACTIVE)
                ->whereHas('rooms', fn (Builder $rq): Builder => $rq->where('status', RoomStatus::PUBLISHED)))
            ->distinct()
            ->orderBy('address')
            ->pluck('address')
            ->values()
            ->all();

        $availabilityCounts = DB::table('rooms')
            ->join('showrooms', 'showrooms.id', '=', 'rooms.showrooms_id')
            ->where('rooms.status', RoomStatus::PUBLISHED->value)
            ->where('showrooms.status', ShowroomStatus::ACTIVE->value)
            ->groupBy('rooms.availability_status')
            ->select('rooms.availability_status', DB::raw('COUNT(*) as aggregate'))
            ->pluck('aggregate', 'availability_status');

        $availabilityStatuses = array_map(
            static fn (RoomAvailabilityStatus $status): array => [
                'value' => $status->value,
                'name' => $status->name,
                'label' => $status->label(),
                'roomsCount' => (int) ($availabilityCounts->get($status->value) ?? 0),
            ],
            RoomAvailabilityStatus::cases()
        );

        return [
            'totalRoomsCount' => (int) ($catalogStats->total_rooms ?? 0),
            'priceRange' => [
                'min' => $catalogStats && $catalogStats->min_price !== null ? round((float) $catalogStats->min_price, 2) : 0.0,
                'max' => $catalogStats && $catalogStats->max_price !== null ? round((float) $catalogStats->max_price, 2) : 0.0,
            ],
            'categories' => $categories,
            'tags' => $tags,
            'showrooms' => $showrooms,
            'cities' => $cities,
            'areas' => $areas,
            'availabilityStatuses' => $availabilityStatuses,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyCatalogFilters(Builder $query, array $filters): void
    {
        $keyword = isset($filters['search']) ? trim((string) $filters['search']) : null;
        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('rooms.name', 'like', "%{$keyword}%")
                    ->orWhere('rooms.sku', 'like', "%{$keyword}%")
                    ->orWhere('rooms.description', 'like', "%{$keyword}%")
                    ->orWhereHas('showroom', fn (Builder $sq): Builder => $sq->where('name', 'like', "%{$keyword}%"))
                    ->orWhereHas('category', fn (Builder $cq): Builder => $cq
                        ->where('name->ar', 'like', "%{$keyword}%")
                        ->orWhere('name->en', 'like', "%{$keyword}%"))
                    ->orWhereHas('tags', fn (Builder $tq): Builder => $tq
                        ->where('name->ar', 'like', "%{$keyword}%")
                        ->orWhere('name->en', 'like', "%{$keyword}%"))
                    ->orWhereHas('components', fn (Builder $cmq): Builder => $cmq
                        ->where('name', 'like', "%{$keyword}%")
                        ->orWhereHas('attributes', fn (Builder $aq): Builder => $aq->where('value', 'like', "%{$keyword}%")));
            });
        }

        if (! empty($filters['categoryId'])) {
            $query->where('rooms.category_id', (int) $filters['categoryId']);
        }

        $finalPriceExpr = $this->finalPriceExpression();
        $hasCustomMin = isset($filters['priceMin']) && $filters['priceMin'] !== '';
        $hasCustomMax = isset($filters['priceMax']) && $filters['priceMax'] !== '';

        if ($hasCustomMin || $hasCustomMax) {
            if ($hasCustomMin) {
                $query->whereRaw("{$finalPriceExpr} >= CAST(? AS DECIMAL(12,2))", [(float) $filters['priceMin']]);
            }

            if ($hasCustomMax) {
                $query->whereRaw("{$finalPriceExpr} <= CAST(? AS DECIMAL(12,2))", [(float) $filters['priceMax']]);
            }
        } elseif (! empty($filters['priceRange']) && $filters['priceRange'] !== 'all') {
            match ((string) $filters['priceRange']) {
                'under_50k' => $query->whereRaw("{$finalPriceExpr} < CAST(? AS DECIMAL(12,2))", [50000]),
                '50k_100k' => $query->whereRaw("{$finalPriceExpr} >= CAST(? AS DECIMAL(12,2)) AND {$finalPriceExpr} <= CAST(? AS DECIMAL(12,2))", [50000, 100000]),
                '100k_150k' => $query->whereRaw("{$finalPriceExpr} >= CAST(? AS DECIMAL(12,2)) AND {$finalPriceExpr} <= CAST(? AS DECIMAL(12,2))", [100000, 150000]),
                'over_150k' => $query->whereRaw("{$finalPriceExpr} >= CAST(? AS DECIMAL(12,2))", [150000]),
                default => null,
            };
        }

        $city = isset($filters['city']) ? trim((string) $filters['city']) : null;
        $area = isset($filters['area']) ? trim((string) $filters['area']) : null;

        if (($city !== null && $city !== '') || ($area !== null && $area !== '')) {
            $query->whereHas('showroom.branches', function (Builder $bq) use ($city, $area): void {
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

        if (! empty($filters['showroomIds']) && is_array($filters['showroomIds'])) {
            $query->whereIn('rooms.showrooms_id', array_values(array_map('intval', $filters['showroomIds'])));
        }

        if (! empty($filters['tagIds']) && is_array($filters['tagIds'])) {
            $tagIds = array_values(array_map('intval', $filters['tagIds']));
            $query->whereHas('tags', fn (Builder $tq): Builder => $tq->whereIn('tags.id', $tagIds));
        }

        $material = isset($filters['material']) ? trim((string) $filters['material']) : null;
        if ($material !== null && $material !== '') {
            $query->whereHas('components', function (Builder $cq) use ($material): void {
                $cq->where('name', 'like', "%{$material}%")
                    ->orWhere('description', 'like', "%{$material}%")
                    ->orWhereHas('attributes', fn (Builder $aq): Builder => $aq
                        ->where('value', 'like', "%{$material}%")
                        ->orWhere('name', 'like', "%{$material}%"));
            });
        }

        if (isset($filters['availabilityStatus']) && $filters['availabilityStatus'] !== '') {
            $query->where('rooms.availability_status', (int) $filters['availabilityStatus']);
        }
    }

    private function applyCatalogSort(Builder $query, string $sort): void
    {
        $finalPriceExpr = $this->finalPriceExpression();

        match ($sort) {
            'price_asc' => $query->orderByRaw("{$finalPriceExpr} ASC")->orderBy('rooms.id'),
            'price_desc' => $query->orderByRaw("{$finalPriceExpr} DESC")->orderBy('rooms.id'),
            'rating_desc' => $query->orderByDesc('reviews_avg')->orderByDesc('reviews_count')->orderBy('rooms.id'),
            'latest' => $query->orderByDesc('rooms.published_at')->orderByDesc('rooms.id'),
            default => $query
                ->orderByDesc('is_promoted_order')
                ->orderByDesc('reviews_avg')
                ->orderByDesc('rooms.published_at')
                ->orderByDesc('rooms.id'),
        };
    }

    private function finalPriceExpression(): string
    {
        $percentageType = DiscountType::PERCENTAGE->value;
        $fixedType = DiscountType::FIXED->value;

        return "(CASE
            WHEN rooms.discount_type = {$percentageType} AND rooms.discount_value > 0
                THEN CASE
                    WHEN rooms.discount_value >= 100 THEN 0
                    ELSE rooms.price - (rooms.price * rooms.discount_value / 100.0)
                END
            WHEN rooms.discount_type = {$fixedType} AND rooms.discount_value > 0
                THEN CASE
                    WHEN rooms.price - rooms.discount_value < 0 THEN 0
                    ELSE rooms.price - rooms.discount_value
                END
            ELSE rooms.price
        END)";
    }

    /**
     * Prefer selecting rooms from distinct showrooms, filling with remaining rooms if needed.
     *
     * @param  Collection<int, Room>  $candidates
     * @return Collection<int, Room>
     */
    private function pickDistinctShowrooms(Collection $candidates, int $limit): Collection
    {
        $selected = collect();
        $usedShowrooms = [];

        foreach ($candidates as $room) {
            if (in_array($room->showrooms_id, $usedShowrooms, true)) {
                continue;
            }
            $selected->push($room);
            $usedShowrooms[] = $room->showrooms_id;

            if ($selected->count() === $limit) {
                return $selected;
            }
        }

        foreach ($candidates as $room) {
            if ($selected->contains('id', $room->id)) {
                continue;
            }
            $selected->push($room);

            if ($selected->count() === $limit) {
                break;
            }
        }

        return $selected;
    }
}
