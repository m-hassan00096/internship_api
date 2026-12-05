<?php

namespace App\Services\V1\Client;

use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Enums\VerificationStatus;
use App\Models\Showroom;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ClientShowroomService
{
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
}
