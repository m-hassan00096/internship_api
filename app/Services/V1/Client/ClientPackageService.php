<?php

namespace App\Services\V1\Client;

use App\Enums\PromotionStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Models\Package;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ClientPackageService
{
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
                    ->with(['category']),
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
}
