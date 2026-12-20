<?php

namespace App\Services\V1\Client;

use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Http\Resources\V1\Client\ClientCategoryTaxonomyResource;
use App\Models\Category;
use App\Models\Room;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClientCategoryService
{
    private const MAX_CARD_TAGS = 3;

    /**
     * Retrieve active categories with published room counts, top room tags, and total catalog count.
     *
     * @return array{totalRoomsCount: int, categories: array<int, array<string, mixed>>}
     */
    public function getTaxonomyIndex(?string $search = null): array
    {
        $normalizedSearch = $search !== null ? trim($search) : null;

        $categoriesQuery = Category::active()
            ->withPublishedRoomsCount();

        if ($normalizedSearch !== null && $normalizedSearch !== '') {
            $categoriesQuery->where(function (Builder $query) use ($normalizedSearch): void {
                $query->where('name->ar', 'like', "%{$normalizedSearch}%")
                    ->orWhere('name->en', 'like', "%{$normalizedSearch}%")
                    ->orWhere('slug', 'like', "%{$normalizedSearch}%");
            });
        }

        $categories = $categoriesQuery
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $totalRoomsCount = Room::published()
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->count();

        $this->attachTagsToCategories($categories);

        return [
            'totalRoomsCount' => $totalRoomsCount,
            'categories' => ClientCategoryTaxonomyResource::collection($categories)->resolve(),
        ];
    }

    /**
     * Batch-load active tags used in published rooms per category without N+1 queries.
     *
     * @param  Collection<int, Category>  $categories
     */
    private function attachTagsToCategories(Collection $categories): void
    {
        $categoryIds = $categories->pluck('id')->all();

        if (empty($categoryIds)) {
            return;
        }

        $tagUsageRows = DB::table('room_tags')
            ->join('rooms', 'rooms.id', '=', 'room_tags.room_id')
            ->join('showrooms', 'showrooms.id', '=', 'rooms.showrooms_id')
            ->join('tags', 'tags.id', '=', 'room_tags.tag_id')
            ->whereIn('rooms.category_id', $categoryIds)
            ->where('rooms.status', RoomStatus::PUBLISHED->value)
            ->where('showrooms.status', ShowroomStatus::ACTIVE->value)
            ->where('tags.is_active', true)
            ->groupBy('rooms.category_id', 'tags.id')
            ->select('rooms.category_id', 'tags.id as tag_id', DB::raw('COUNT(*) as usage_count'))
            ->orderByDesc('usage_count')
            ->orderBy('tags.id')
            ->get();

        $tagsById = Tag::query()
            ->whereIn('id', $tagUsageRows->pluck('tag_id')->unique()->all())
            ->get()
            ->keyBy('id');

        $groupedByCategory = $tagUsageRows->groupBy('category_id');

        foreach ($categories as $category) {
            $categoryRows = $groupedByCategory->get($category->id, collect());

            $topTags = $categoryRows
                ->take(self::MAX_CARD_TAGS)
                ->map(static function (object $row) use ($tagsById): ?array {
                    /** @var Tag|null $tag */
                    $tag = $tagsById->get((int) $row->tag_id);

                    return $tag ? [
                        'id' => (int) $tag->id,
                        'name' => $tag->localizedName(),
                        'slug' => $tag->slug,
                    ] : null;
                })
                ->filter()
                ->values()
                ->all();

            $category->setAttribute('taxonomy_tags', $topTags);
            $category->setAttribute('extra_tags_count', max(0, $categoryRows->count() - self::MAX_CARD_TAGS));
        }
    }
}
