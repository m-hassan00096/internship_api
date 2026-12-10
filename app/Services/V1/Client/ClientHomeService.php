<?php

namespace App\Services\V1\Client;

use App\Enums\PackageStatus;
use App\Enums\PromotionStatus;
use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Helpers\MediaUrl;
use App\Http\Resources\V1\Client\ClientCategoryResource;
use App\Http\Resources\V1\Client\ClientCollectionResource;
use App\Http\Resources\V1\Client\ClientHomeComparisonResource;
use App\Http\Resources\V1\Client\ClientPackageCardResource;
use App\Http\Resources\V1\Client\ClientRoomCardResource;
use App\Http\Resources\V1\Client\ClientShowroomCardResource;
use App\Models\Category;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\Room;
use App\Models\Showroom;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

class ClientHomeService
{
    private const DEFAULT_PLANNER_BUDGET = 300000.0;

    public function __construct(
        private ClientRoomService $roomService,
        private ClientPackageService $packageService,
        private ClientShowroomService $showroomService,
    ) {}

    /**
     * Build the aggregated storefront home page payload.
     *
     * @return array<string, mixed>
     */
    public function getHomeData(): array
    {
        $banners = $this->getBanners();
        $featuredShowrooms = $this->showroomService->getFeatured(4);
        $featuredRooms = $this->roomService->getFeatured(3);
        $featuredPackages = $this->packageService->getFeatured(3);

        $categories = Category::active()
            ->withPublishedRoomsCount()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return [
            'stats' => $this->getStats(),
            'heroBanners' => $banners['heroBanners'],
            'promoBanners' => $banners['promoBanners'],
            'categories' => ClientCategoryResource::collection($categories)->resolve(),
            'featuredPackages' => ClientPackageCardResource::collection($featuredPackages)->resolve(),
            'featuredShowrooms' => ClientShowroomCardResource::collection($featuredShowrooms)->resolve(),
            'featuredRooms' => ClientRoomCardResource::collection($featuredRooms)->resolve(),
            'comparisonPreview' => ClientHomeComparisonResource::collection($this->roomService->getComparisonPreview($featuredRooms))->resolve(),
            'curatedCollections' => ClientCollectionResource::collection($this->getCuratedCollections())->resolve(),
            'plannerPreview' => $this->getPlannerPreview(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function getStats(): array
    {
        return [
            'showroomsCount' => Showroom::where('status', ShowroomStatus::ACTIVE)->count(),
            'roomsCount' => Room::published()
                ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
                ->count(),
            'packagesCount' => Package::published()
                ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
                ->count(),
            'collectionsCount' => Tag::active()->count(),
        ];
    }

    /**
     * Fetch active promotional banners split between the hero carousel and mid/bottom placements.
     *
     * @return array{heroBanners: array<int, array<string, mixed>>, promoBanners: array<int, array<string, mixed>>}
     */
    private function getBanners(): array
    {
        $now = now();

        $promotions = Promotion::query()
            ->where('status', PromotionStatus::ACTIVE)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->whereHas('showroom', fn (Builder $q): Builder => $q->where('status', ShowroomStatus::ACTIVE))
            ->with([
                'promotionType',
                'showroom.activeVerification',
                'promotable' => function (MorphTo $morphTo): void {
                    $morphTo->morphWith([
                        Room::class => ['primaryImage', 'images', 'category'],
                        Package::class => [],
                        Showroom::class => [],
                    ]);
                },
            ])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Promotion $promo): bool => $this->isPublicPromotable($promo))
            ->values();

        $heroBanners = $promotions
            ->filter(fn (Promotion $promo): bool => $promo->promotionType?->placement === 'banner')
            ->take(5)
            ->map(fn (Promotion $promo): array => $this->formatBanner($promo))
            ->values()
            ->all();

        if (empty($heroBanners)) {
            $heroBanners[] = [
                'id' => null,
                'badge' => __('client/home.banners.hero_badge'),
                'title' => __('client/home.banners.hero_title'),
                'subtitle' => __('client/home.banners.hero_subtitle'),
                'image' => null,
                'ctaLabel' => __('client/home.banners.banner_cta'),
                'targetType' => null,
                'targetId' => null,
                'showroom' => null,
                'isPromoted' => 0,
            ];
        }

        $usedHeroIds = collect($heroBanners)->pluck('id')->filter()->all();

        $promoBanners = $promotions
            ->reject(fn (Promotion $promo): bool => in_array($promo->id, $usedHeroIds, true))
            ->take(2)
            ->map(fn (Promotion $promo): array => $this->formatBanner($promo))
            ->values()
            ->all();

        return [
            'heroBanners' => $heroBanners,
            'promoBanners' => $promoBanners,
        ];
    }

    private function isPublicPromotable(Promotion $promo): bool
    {
        $target = $promo->promotable;
        if (! $target) {
            return false;
        }

        if ($target instanceof Room) {
            return $target->status === RoomStatus::PUBLISHED;
        }

        if ($target instanceof Package) {
            return $target->status === PackageStatus::PUBLISHED;
        }

        if ($target instanceof Showroom) {
            return $target->status === ShowroomStatus::ACTIVE;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBanner(Promotion $promo): array
    {
        $target = $promo->promotable;
        $image = null;
        $title = $promo->showroom?->name;
        $subtitle = null;
        $targetType = null;
        $targetId = null;

        if ($target instanceof Room) {
            $targetType = 'room';
            $targetId = $target->id;
            $title = $target->name;
            $subtitle = $target->description;
            $image = MediaUrl::from($target->primaryImage?->image_path ?? $target->images->first()?->image_path);
        } elseif ($target instanceof Package) {
            $targetType = 'package';
            $targetId = $target->id;
            $title = $target->name;
            $subtitle = $target->description;
            $image = MediaUrl::from($target->image_path);
        } elseif ($target instanceof Showroom) {
            $targetType = 'showroom';
            $targetId = $target->id;
            $title = $target->name;
            $subtitle = $target->bio;
            $image = MediaUrl::from($target->cover_image ?? $target->logo);
        }

        return [
            'id' => $promo->id,
            'badge' => __('client/home.banners.promoted_badge'),
            'title' => $title,
            'subtitle' => $subtitle,
            'image' => $image,
            'ctaLabel' => __('client/home.banners.featured_cta'),
            'targetType' => $targetType,
            'targetId' => $targetId,
            'showroom' => $promo->showroom ? [
                'id' => $promo->showroom->id,
                'name' => $promo->showroom->name,
                'slug' => $promo->showroom->slug,
            ] : null,
            'isPromoted' => 1,
        ];
    }

    /**
     * @return Collection<int, Tag>
     */
    private function getCuratedCollections(): Collection
    {
        return Tag::active()
            ->withCount([
                'rooms as rooms_count' => fn (Builder $q): Builder => $q
                    ->where('status', RoomStatus::PUBLISHED)
                    ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE)),
            ])
            ->with([
                'rooms' => fn ($q) => $q
                    ->where('status', RoomStatus::PUBLISHED)
                    ->whereHas('showroom', fn (Builder $sq): Builder => $sq->where('status', ShowroomStatus::ACTIVE))
                    ->with(['primaryImage', 'images', 'showroom'])
                    ->limit(6),
            ])
            ->orderByDesc('rooms_count')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(4)
            ->get();
    }

    /**
     * Build a preview for the "Plan Your Home" widget using published rooms from distinct showrooms.
     *
     * @return array<string, mixed>
     */
    private function getPlannerPreview(): array
    {
        $budget = self::DEFAULT_PLANNER_BUDGET;

        $candidateRooms = $this->roomService->publicQuery()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $selected = collect();
        $usedShowrooms = [];

        foreach ($candidateRooms as $room) {
            if (in_array($room->showrooms_id, $usedShowrooms, true)) {
                continue;
            }
            $selected->push($room);
            $usedShowrooms[] = $room->showrooms_id;

            if ($selected->count() === 4) {
                break;
            }
        }

        if ($selected->count() < 4) {
            foreach ($candidateRooms as $room) {
                if ($selected->contains('id', $room->id)) {
                    continue;
                }
                $selected->push($room);
                if ($selected->count() === 4) {
                    break;
                }
            }
        }

        $totalSelected = round((float) $selected->sum(fn (Room $room): float => $room->finalPrice()), 2);
        $remaining = max(0.0, round($budget - $totalSelected, 2));
        $coveragePercentage = $budget > 0
            ? min(100.0, round(($totalSelected / $budget) * 100, 1))
            : 0.0;

        return [
            'projectName' => __('client/home.planner.default_project_name'),
            'roomsCount' => $selected->count(),
            'budget' => $budget,
            'totalSelected' => $totalSelected,
            'remaining' => $remaining,
            'coveragePercentage' => $coveragePercentage,
            'isUserProject' => 0,
            'rooms' => $selected->map(static function (Room $room): array {
                $imagePath = $room->primaryImage?->image_path ?? $room->images->first()?->image_path;

                return [
                    'id' => $room->id,
                    'name' => $room->name,
                    'price' => $room->finalPrice(),
                    'image' => MediaUrl::from($imagePath),
                    'showroomName' => $room->showroom?->name,
                ];
            })->values()->all(),
        ];
    }
}
