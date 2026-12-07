<?php

namespace App\Services\V1\Client;

use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\ShowroomStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Http\Resources\V1\Client\ClientComparisonRoomResource;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientRoomService
{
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
            ->withExists([
                'promotions as is_promoted_order' => fn (Builder $q): Builder => $q
                    ->where('status', PromotionStatus::ACTIVE)
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>=', $now),
            ])
            ->withCount([
                'reviews as reviews_count' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED),
            ])
            ->withAvg([
                'reviews as reviews_avg' => fn (Builder $q): Builder => $q->where('status', ReviewStatus::APPROVED),
            ], 'rating');

        $user = Auth::guard('web')->user();

        if ($user instanceof User && $user->role === UserScope::CLIENT && $user->user_active === UserActive::ACTIVE) {
            $query->withExists([
                'favoritedBy as is_saved' => fn (Builder $q): Builder => $q->where('users.id', $user->id),
            ]);
        }

        return $query;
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
     * Compare 2 to 4 published rooms side by side.
     *
     * @param  array<int, int>  $roomIds
     * @return array<int, array<string, mixed>>
     */
    public function compareRooms(array $roomIds): array
    {
        $ids = array_values(array_map('intval', $roomIds));

        $rooms = $this->publicQuery()
            ->with([
                'components.attributes',
                'tags' => fn ($q) => $q->where('is_active', true),
                'packages' => fn ($q) => $q->where('status', PackageStatus::PUBLISHED),
                'showroom.branches' => fn ($q) => $q->where('is_active', true),
            ])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($rooms->count() !== count($ids)) {
            throw new NotFoundHttpException(__('client/home.errors.rooms_not_available'));
        }

        $ordered = collect($ids)->map(static fn (int $id): Room => $rooms->get($id));
        $lowestPrice = $ordered->min(static fn (Room $room): float => $room->finalPrice());

        $ordered->each(static function (Room $room) use ($lowestPrice): void {
            $room->setAttribute('is_lowest_price', $room->finalPrice() === $lowestPrice ? 1 : 0);
        });

        return ClientComparisonRoomResource::collection($ordered)->resolve();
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
