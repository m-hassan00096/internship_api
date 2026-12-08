<?php

namespace App\Services\V1\Client;

use App\Enums\DiscountType;
use App\Http\Resources\V1\Client\ClientFavoriteRoomResource;
use App\Models\Category;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientFavoriteService
{
    private const DEFAULT_PER_PAGE = 6;

    public function __construct(
        private ClientRoomService $roomService
    ) {}

    /**
     * Retrieve filtered, sorted, and paginated favorite rooms along with filter options.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listFavorites(User $user, array $filters = []): array
    {
        $baseQuery = $this->savedRoomsBaseQuery($user);

        $totalSaved = (clone $baseQuery)->count();

        $categoryCounts = (clone $baseQuery)
            ->select('rooms.category_id', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('rooms.category_id')
            ->pluck('aggregate', 'rooms.category_id');

        $categories = Category::active()
            ->whereIn('id', $categoryCounts->keys()->filter()->all())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->localizedName(),
                'roomsCount' => (int) ($categoryCounts->get($category->id) ?? 0),
            ])
            ->values()
            ->all();

        $showroomCounts = (clone $baseQuery)
            ->select('rooms.showrooms_id', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('rooms.showrooms_id')
            ->pluck('aggregate', 'rooms.showrooms_id');

        $showrooms = Showroom::query()
            ->with('mainBranch')
            ->whereIn('id', $showroomCounts->keys()->filter()->all())
            ->orderBy('name')
            ->get()
            ->map(static fn (Showroom $showroom): array => [
                'id' => $showroom->id,
                'name' => $showroom->name,
                'city' => $showroom->relationLoaded('mainBranch') ? $showroom->mainBranch?->city : null,
                'roomsCount' => (int) ($showroomCounts->get($showroom->id) ?? 0),
            ])
            ->values()
            ->all();

        $query = (clone $baseQuery)->with(['components']);

        $search = isset($filters['search']) ? trim((string) $filters['search']) : null;
        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('showroom', fn (Builder $sq): Builder => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn (Builder $cq): Builder => $cq
                        ->where('name->ar', 'like', "%{$search}%")
                        ->orWhere('name->en', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['categoryId'])) {
            $query->where('category_id', (int) $filters['categoryId']);
        }

        if (! empty($filters['showroomIds']) && is_array($filters['showroomIds'])) {
            $query->whereIn('rooms.showrooms_id', array_values(array_map('intval', $filters['showroomIds'])));
        } elseif (! empty($filters['showroomId'])) {
            $query->where('rooms.showrooms_id', (int) $filters['showroomId']);
        }

        $this->applySort($query, $user, (string) ($filters['sort'] ?? 'latest'));

        $perPage = (int) ($filters['perPage'] ?? self::DEFAULT_PER_PAGE);
        $paginator = $query->paginate($perPage);

        return [
            'totalSaved' => $totalSaved,
            'filters' => [
                'categories' => $categories,
                'showrooms' => $showrooms,
            ],
            'items' => ClientFavoriteRoomResource::collection($paginator->items())->resolve(),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Save a published room to the client's favorites list.
     *
     * @return array{roomId: int, isSaved: int, totalSaved: int}
     *
     * @throws NotFoundHttpException
     */
    public function addFavorite(User $user, int $roomId): array
    {
        $room = $this->roomService->publicQuery()->find($roomId);

        if (! $room) {
            throw new NotFoundHttpException(__('client/favorites.errors.room_not_found'));
        }

        $user->favoriteRooms()->syncWithoutDetaching([$room->id]);

        return [
            'roomId' => (int) $room->id,
            'isSaved' => 1,
            'totalSaved' => $this->savedRoomsBaseQuery($user)->count(),
        ];
    }

    /**
     * Remove a room from the client's favorites list.
     *
     * @return array{roomId: int, isSaved: int, totalSaved: int}
     *
     * @throws NotFoundHttpException
     */
    public function removeFavorite(User $user, int $roomId): array
    {
        if (! Room::query()->whereKey($roomId)->exists()) {
            throw new NotFoundHttpException(__('client/favorites.errors.room_not_found'));
        }

        $user->favoriteRooms()->detach($roomId);

        return [
            'roomId' => $roomId,
            'isSaved' => 0,
            'totalSaved' => $this->savedRoomsBaseQuery($user)->count(),
        ];
    }

    /**
     * Base query scoped to published rooms from active showrooms saved by the client.
     */
    private function savedRoomsBaseQuery(User $user): Builder
    {
        return $this->roomService->publicQuery()
            ->whereHas('favoritedBy', fn (Builder $q): Builder => $q->where('users.id', $user->id));
    }

    /**
     * Apply requested sort order on the favorites query.
     */
    private function applySort(Builder $query, User $user, string $sort): void
    {
        $finalPriceSql = 'CASE
            WHEN rooms.discount_type = ? AND rooms.discount_value > 0 AND rooms.discount_value >= 100 THEN 0
            WHEN rooms.discount_type = ? AND rooms.discount_value > 0
                THEN rooms.price - (rooms.price * rooms.discount_value / 100.0)
            WHEN rooms.discount_type = ? AND rooms.discount_value > 0 AND rooms.discount_value >= rooms.price THEN 0
            WHEN rooms.discount_type = ? AND rooms.discount_value > 0
                THEN rooms.price - rooms.discount_value
            ELSE rooms.price
        END';

        $priceBindings = [
            DiscountType::PERCENTAGE->value,
            DiscountType::PERCENTAGE->value,
            DiscountType::FIXED->value,
            DiscountType::FIXED->value,
        ];

        match ($sort) {
            'price_asc' => $query->orderByRaw($finalPriceSql.' ASC', $priceBindings)->orderByDesc('rooms.id'),
            'price_desc' => $query->orderByRaw($finalPriceSql.' DESC', $priceBindings)->orderByDesc('rooms.id'),
            'rating_desc' => $query->orderByDesc('reviews_avg')->orderByDesc('reviews_count')->orderByDesc('rooms.id'),
            default => $query
                ->orderByDesc(
                    DB::table('favorites')
                        ->select('created_at')
                        ->whereColumn('favorites.room_id', 'rooms.id')
                        ->where('favorites.user_id', $user->id)
                        ->limit(1)
                )
                ->orderByDesc(
                    DB::table('favorites')
                        ->select('id')
                        ->whereColumn('favorites.room_id', 'rooms.id')
                        ->where('favorites.user_id', $user->id)
                        ->limit(1)
                )
                ->orderByDesc('rooms.id'),
        };
    }
}
