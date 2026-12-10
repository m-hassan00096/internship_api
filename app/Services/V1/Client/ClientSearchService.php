<?php

namespace App\Services\V1\Client;

use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Http\Resources\V1\Client\ClientPackageCardResource;
use App\Http\Resources\V1\Client\ClientRoomCardResource;
use App\Http\Resources\V1\Client\ClientShowroomCardResource;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;

class ClientSearchService
{
    public function __construct(
        private ClientRoomService $roomService,
        private ClientPackageService $packageService,
        private ClientShowroomService $showroomService,
    ) {}

    /**
     * Global storefront search across published rooms, packages, and active showrooms.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function search(array $filters): array
    {
        $keyword = isset($filters['keyword']) ? trim((string) $filters['keyword']) : null;
        $categoryId = ! empty($filters['categoryId']) ? (int) $filters['categoryId'] : null;
        $type = (string) ($filters['type'] ?? 'all');
        $perPage = (int) ($filters['perPage'] ?? 10);

        $targets = [
            'rooms' => [
                'query' => $this->roomService->searchQuery($keyword, $categoryId),
                'resource' => ClientRoomCardResource::class,
            ],
            'packages' => [
                'query' => $this->packageService->searchQuery($keyword, $categoryId),
                'resource' => ClientPackageCardResource::class,
            ],
            'showrooms' => [
                'query' => $this->showroomService->searchQuery($keyword, $categoryId),
                'resource' => ClientShowroomCardResource::class,
            ],
        ];

        $roomsTotal = (clone $targets['rooms']['query'])->count();
        $packagesTotal = (clone $targets['packages']['query'])->count();
        $showroomsTotal = (clone $targets['showrooms']['query'])->count();

        $counts = [
            'rooms' => $roomsTotal,
            'packages' => $packagesTotal,
            'showrooms' => $showroomsTotal,
            'total' => $roomsTotal + $packagesTotal + $showroomsTotal,
        ];

        $directMatch = $this->resolveDirectMatch($keyword);

        if (isset($targets[$type])) {
            $paginator = $targets[$type]['query']->paginate($perPage);
            $resourceClass = $targets[$type]['resource'];

            return [
                'type' => $type,
                'directMatch' => $directMatch,
                'counts' => $counts,
                'items' => $resourceClass::collection($paginator->items())->resolve(),
                'pagination' => [
                    'currentPage' => $paginator->currentPage(),
                    'lastPage' => $paginator->lastPage(),
                    'perPage' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ];
        }

        return [
            'type' => 'all',
            'directMatch' => $directMatch,
            'counts' => $counts,
            'rooms' => ClientRoomCardResource::collection($targets['rooms']['query']->limit($perPage)->get())->resolve(),
            'packages' => ClientPackageCardResource::collection($targets['packages']['query']->limit($perPage)->get())->resolve(),
            'showrooms' => ClientShowroomCardResource::collection($targets['showrooms']['query']->limit($perPage)->get())->resolve(),
        ];
    }

    /**
     * Find a matching active category or tag for the direct architectural match banner.
     *
     * @return array<string, mixed>|null
     */
    private function resolveDirectMatch(?string $keyword): ?array
    {
        if ($keyword === null || $keyword === '') {
            return null;
        }

        $category = Category::active()
            ->withPublishedRoomsCount()
            ->where(function (Builder $q) use ($keyword): void {
                $q->where('name->ar', 'like', "%{$keyword}%")
                    ->orWhere('name->en', 'like', "%{$keyword}%")
                    ->orWhere('slug', 'like', "%{$keyword}%");
            })
            ->orderByDesc('rooms_count')
            ->first();

        if ($category) {
            return [
                'type' => 'category',
                'id' => $category->id,
                'name' => $category->localizedName(),
                'slug' => $category->slug,
                'roomsCount' => (int) ($category->rooms_count ?? 0),
            ];
        }

        $tag = Tag::active()
            ->withCount([
                'rooms as rooms_count' => fn (Builder $q): Builder => $q
                    ->where('status', RoomStatus::PUBLISHED)
                    ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE)),
            ])
            ->where(function (Builder $q) use ($keyword): void {
                $q->where('name->ar', 'like', "%{$keyword}%")
                    ->orWhere('name->en', 'like', "%{$keyword}%")
                    ->orWhere('slug', 'like', "%{$keyword}%");
            })
            ->orderByDesc('rooms_count')
            ->first();

        if ($tag) {
            return [
                'type' => 'tag',
                'id' => $tag->id,
                'name' => $tag->localizedName(),
                'slug' => $tag->slug,
                'roomsCount' => (int) ($tag->rooms_count ?? 0),
            ];
        }

        return null;
    }
}
