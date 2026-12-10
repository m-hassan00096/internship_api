<?php

namespace App\Services\V1\Client;

use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Helpers\MediaUrl;
use App\Http\Resources\V1\Client\ClientMyHomeSpaceResource;
use App\Http\Resources\V1\Client\ClientPackageCardResource;
use App\Models\HomePlan;
use App\Models\HomeSpace;
use App\Models\Package;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientMyHomeService
{
    private const SMART_RECOMMENDATIONS_LIMIT = 3;

    private const SUGGESTED_PACKAGES_LIMIT = 2;

    public function __construct(
        private ClientRoomService $roomService,
        private ClientPackageService $packageService
    ) {}

    /**
     * Build the full My Home dashboard payload for the authenticated client.
     *
     * @return array<string, mixed>
     */
    public function getOverview(User $user): array
    {
        $plan = $this->resolveOrCreatePlan($user);

        $plan->load([
            'spaces.category',
            'spaces.room' => fn ($q) => $q->with(['primaryImage', 'images', 'showroom']),
        ]);

        /** @var Collection<int, HomeSpace> $spaces */
        $spaces = $plan->spaces;
        $activeRooms = $spaces
            ->map(fn (HomeSpace $space): ?Room => $this->resolveAvailableRoom($space))
            ->filter();

        $hasBudget = $plan->budget !== null;
        $budget = $hasBudget ? round((float) $plan->budget, 2) : null;
        $selectedTotal = round((float) $activeRooms->sum(fn (Room $room): float => $room->finalPrice()), 2);
        $remainingBudget = $hasBudget ? round($budget - $selectedTotal, 2) : null;
        $exceededAmount = ($hasBudget && $selectedTotal > $budget)
            ? round($selectedTotal - $budget, 2)
            : 0.0;
        $isWithinBudget = ! $hasBudget || $selectedTotal <= $budget;

        $completedSpacesCount = $activeRooms->count();
        $totalSpacesCount = $spaces->count();
        $emptySpacesCount = max(0, $totalSpacesCount - $completedSpacesCount);

        $distinctShowrooms = $activeRooms
            ->pluck('showroom')
            ->filter()
            ->unique('id')
            ->values();

        $coveragePercentage = ($hasBudget && $budget > 0)
            ? min(100.0, round(($selectedTotal / $budget) * 100, 1))
            : 0.0;

        return [
            'plan' => [
                'id' => (int) $plan->id,
                'name' => $plan->name,
                'hasBudget' => $hasBudget ? 1 : 0,
                'budget' => $budget,
            ],
            'summary' => [
                'hasBudget' => $hasBudget ? 1 : 0,
                'estimatedBudget' => $budget,
                'selectedTotal' => $selectedTotal,
                'remainingBudget' => $remainingBudget,
                'exceededAmount' => $exceededAmount,
                'isWithinBudget' => $isWithinBudget ? 1 : 0,
                'coveragePercentage' => $coveragePercentage,
                'readiness' => [
                    'completedSpaces' => $completedSpacesCount,
                    'totalSpaces' => $totalSpacesCount,
                    'emptySpaces' => $emptySpacesCount,
                ],
                'showroomsDiversity' => [
                    'count' => $distinctShowrooms->count(),
                    'names' => $distinctShowrooms->pluck('name')->values()->all(),
                ],
            ],
            'priceAlerts' => $this->buildPriceAlerts($spaces),
            'spaces' => ClientMyHomeSpaceResource::collection($spaces)->resolve(),
            'smartRecommendations' => $this->buildSmartRecommendations($spaces, $remainingBudget),
            'suggestedPackages' => $this->buildSuggestedPackages($budget),
        ];
    }

    /**
     * Update plan name and/or estimated budget, returning the refreshed overview.
     *
     * @param  array{name?: string, budget?: numeric|null}  $data
     * @return array<string, mixed>
     */
    public function updatePlan(User $user, array $data): array
    {
        $plan = $this->resolveOrCreatePlan($user);

        if (array_key_exists('name', $data)) {
            $plan->name = trim((string) $data['name']);
        }

        if (array_key_exists('budget', $data)) {
            $plan->budget = $data['budget'] !== null ? round((float) $data['budget'], 2) : null;
        }

        $plan->save();

        return $this->getOverview($user);
    }

    /**
     * Add a new space to the client's home plan.
     *
     * @param  array{name: string, categoryId?: ?int, roomId?: ?int}  $data
     * @return array<string, mixed>
     */
    public function addSpace(User $user, array $data): array
    {
        $plan = $this->resolveOrCreatePlan($user);

        $room = null;
        $categoryId = isset($data['categoryId']) ? (int) $data['categoryId'] : null;

        if (! empty($data['roomId'])) {
            $room = $this->findAvailableRoomOrFail((int) $data['roomId']);
            $this->ensureCompatibleCategory($room, $categoryId);
        }

        $nextOrder = ((int) $plan->spaces()->max('sort_order')) + 1;

        HomeSpace::query()->create([
            'home_plan_id' => $plan->id,
            'category_id' => $data['categoryId'] ?? null,
            'room_id' => $room?->id,
            'name' => trim((string) $data['name']),
            'selected_price' => $room?->finalPrice(),
            'sort_order' => $nextOrder,
        ]);

        return $this->getOverview($user);
    }

    /**
     * Update an existing space's name, category, or selected room.
     *
     * @param  array{name?: string, categoryId?: ?int, roomId?: ?int}  $data
     * @return array<string, mixed>
     */
    public function updateSpace(User $user, int $spaceId, array $data): array
    {
        $plan = $this->resolveOrCreatePlan($user);
        $space = $this->findOwnedSpaceOrFail($plan, $spaceId);

        $effectiveCategoryId = array_key_exists('categoryId', $data)
            ? ($data['categoryId'] !== null ? (int) $data['categoryId'] : null)
            : $space->category_id;

        if (array_key_exists('name', $data)) {
            $space->name = trim((string) $data['name']);
        }

        if (array_key_exists('categoryId', $data)) {
            $space->category_id = $data['categoryId'];
        }

        if (array_key_exists('roomId', $data)) {
            if ($data['roomId'] === null) {
                $space->room_id = null;
                $space->selected_price = null;
            } else {
                $room = $this->findAvailableRoomOrFail((int) $data['roomId']);
                $this->ensureCompatibleCategory($room, $effectiveCategoryId);
                $space->room_id = $room->id;
                $space->selected_price = $room->finalPrice();
            }
        } elseif (array_key_exists('categoryId', $data) && $space->room_id !== null) {
            $existingRoom = Room::query()->find($space->room_id);
            $this->ensureCompatibleCategory($existingRoom, $effectiveCategoryId);
        }

        $space->save();

        return $this->getOverview($user);
    }

    /**
     * Remove only the assigned room from a space without deleting the space itself.
     *
     * @return array<string, mixed>
     */
    public function clearSpaceRoom(User $user, int $spaceId): array
    {
        $plan = $this->resolveOrCreatePlan($user);
        $space = $this->findOwnedSpaceOrFail($plan, $spaceId);

        $space->update([
            'room_id' => null,
            'selected_price' => null,
        ]);

        return $this->getOverview($user);
    }

    /**
     * Delete a space from the client's home plan.
     *
     * @return array<string, mixed>
     */
    public function deleteSpace(User $user, int $spaceId): array
    {
        $plan = $this->resolveOrCreatePlan($user);
        $space = $this->findOwnedSpaceOrFail($plan, $spaceId);

        $space->delete();

        return $this->getOverview($user);
    }

    /**
     * Retrieve the client's home plan or initialize a default one.
     */
    private function resolveOrCreatePlan(User $user): HomePlan
    {
        return HomePlan::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'name' => __('client/my_home.defaults.plan_name'),
                'budget' => null,
            ]
        );
    }

    /**
     * Find a space owned by the given plan or fail with 404.
     *
     * @throws NotFoundHttpException
     */
    private function findOwnedSpaceOrFail(HomePlan $plan, int $spaceId): HomeSpace
    {
        $space = HomeSpace::query()
            ->where('home_plan_id', $plan->id)
            ->find($spaceId);

        if (! $space) {
            throw new NotFoundHttpException(__('client/my_home.errors.space_not_found'));
        }

        return $space;
    }

    /**
     * Prevent assigning a room from a different category when the space has a category assigned.
     *
     * @throws ValidationException
     */
    private function ensureCompatibleCategory(?Room $room, ?int $spaceCategoryId): void
    {
        if ($room === null || $spaceCategoryId === null) {
            return;
        }

        if ((int) $room->category_id !== $spaceCategoryId) {
            throw ValidationException::withMessages([
                'roomId' => [__('client/my_home.errors.incompatible_category')],
            ]);
        }
    }

    /**
     * Find a published room from an active showroom or fail with 404.
     *
     * @throws NotFoundHttpException
     */
    private function findAvailableRoomOrFail(int $roomId): Room
    {
        $room = $this->roomService->publicQuery()->find($roomId);

        if (! $room) {
            throw new NotFoundHttpException(__('client/my_home.errors.room_not_found'));
        }

        return $room;
    }

    /**
     * Return the space's room only when published and tied to an active showroom.
     */
    private function resolveAvailableRoom(HomeSpace $space): ?Room
    {
        $room = $space->room;

        if (
            $room === null
            || $room->status !== RoomStatus::PUBLISHED
            || $room->showroom === null
            || $room->showroom->status !== ShowroomStatus::ACTIVE
        ) {
            return null;
        }

        return $room;
    }

    /**
     * Detect live showroom price updates compared to snapshot prices saved on spaces.
     *
     * @param  Collection<int, HomeSpace>  $spaces
     * @return array<int, array<string, mixed>>
     */
    private function buildPriceAlerts(Collection $spaces): array
    {
        $alerts = [];

        foreach ($spaces as $space) {
            $room = $this->resolveAvailableRoom($space);

            if ($room === null || $space->selected_price === null) {
                continue;
            }

            $previousPrice = round((float) $space->selected_price, 2);
            $currentPrice = $room->finalPrice();

            if (abs($currentPrice - $previousPrice) < 0.01) {
                continue;
            }

            $alerts[] = [
                'spaceId' => (int) $space->id,
                'spaceName' => $space->name,
                'roomId' => (int) $room->id,
                'roomName' => $room->name,
                'showroomName' => $room->showroom?->name,
                'previousPrice' => $previousPrice,
                'currentPrice' => $currentPrice,
                'difference' => round(abs($currentPrice - $previousPrice), 2),
                'direction' => $currentPrice < $previousPrice ? 'decreased' : 'increased',
            ];
        }

        return $alerts;
    }

    /**
     * Recommend published rooms for the next empty space within remaining budget.
     *
     * @param  Collection<int, HomeSpace>  $spaces
     * @return array<string, mixed>
     */
    private function buildSmartRecommendations(Collection $spaces, ?float $remainingBudget): array
    {
        $targetSpace = $spaces->first(
            fn (HomeSpace $space): bool => $this->resolveAvailableRoom($space) === null
        );

        if (! $targetSpace || ($remainingBudget !== null && $remainingBudget <= 0)) {
            return [
                'targetSpace' => null,
                'remainingBudget' => $remainingBudget !== null ? max(0.0, $remainingBudget) : null,
                'rooms' => [],
            ];
        }

        $selectedRoomIds = $spaces->pluck('room_id')->filter()->values()->all();

        $query = $this->roomService->publicQuery();

        if (! empty($selectedRoomIds)) {
            $query->whereNotIn('id', $selectedRoomIds);
        }

        if ($targetSpace->category_id !== null) {
            $query->where('category_id', $targetSpace->category_id);
        }

        $rooms = $query
            ->orderByDesc('reviews_avg')
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->when(
                $remainingBudget !== null,
                fn ($collection) => $collection->filter(fn (Room $room): bool => $room->finalPrice() <= $remainingBudget)
            )
            ->take(self::SMART_RECOMMENDATIONS_LIMIT)
            ->values();

        return [
            'targetSpace' => [
                'id' => (int) $targetSpace->id,
                'name' => $targetSpace->name,
                'category' => $targetSpace->category ? [
                    'id' => $targetSpace->category->id,
                    'name' => $targetSpace->category->localizedName(),
                ] : null,
            ],
            'remainingBudget' => $remainingBudget,
            'rooms' => $rooms->map(static function (Room $room) use ($remainingBudget): array {
                $imagePath = $room->primaryImage?->image_path
                    ?? $room->images->first()?->image_path;
                $finalPrice = $room->finalPrice();

                return [
                    'id' => (int) $room->id,
                    'name' => $room->name,
                    'image' => MediaUrl::from($imagePath),
                    'price' => $finalPrice,
                    'budgetSavingsAfterSelection' => $remainingBudget !== null
                        ? round($remainingBudget - $finalPrice, 2)
                        : null,
                    'showroom' => $room->showroom ? [
                        'id' => (int) $room->showroom->id,
                        'name' => $room->showroom->name,
                    ] : null,
                ];
            })->all(),
        ];
    }

    /**
     * Suggest published packages compatible with the estimated plan budget.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildSuggestedPackages(?float $budget): array
    {
        $packages = $this->packageService->publicQuery()
            ->orderByDesc('is_promoted_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        if ($budget !== null && $budget > 0) {
            $withinBudget = $packages->filter(function (Package $package) use ($budget): bool {
                $rooms = $package->relationLoaded('rooms') ? $package->rooms : collect();
                $effectivePrice = ! is_null($package->price)
                    ? (float) $package->price
                    : (float) $rooms->sum(fn (Room $room): float => (float) $room->price);

                return $effectivePrice <= $budget;
            });

            if ($withinBudget->isNotEmpty()) {
                $packages = $withinBudget->sortByDesc(function (Package $package): float {
                    $rooms = $package->relationLoaded('rooms') ? $package->rooms : collect();

                    return ! is_null($package->price)
                        ? (float) $package->price
                        : (float) $rooms->sum(fn (Room $room): float => (float) $room->price);
                });
            }
        }

        return ClientPackageCardResource::collection(
            $packages->take(self::SUGGESTED_PACKAGES_LIMIT)->values()
        )->resolve();
    }
}
