<?php

namespace App\Services\V1\Client;

use App\Enums\HttpStatusCode;
use App\Exceptions\ClientComparisonException;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientComparisonService
{
    public const MAX_ROOMS = 4;

    public function __construct(
        private ClientRoomService $roomService
    ) {}

    /**
     * Retrieve the authenticated client's saved comparison items for the unified compare endpoint.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSavedComparisonItems(User $user): array
    {
        return $this->roomService->buildComparisonItems($this->loadUserComparisonRooms($user));
    }

    /**
     * Retrieve the authenticated client's saved comparison payload.
     *
     * @return array{
     *     count: int,
     *     maxCount: int,
     *     canCompare: bool,
     *     category: array{id: int, name: string}|null,
     *     roomIds: array<int, int>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function getComparisons(User $user): array
    {
        return $this->formatPayload($this->loadUserComparisonRooms($user));
    }

    /**
     * Add a published room to the client's saved comparison list, enforcing max capacity and single category.
     *
     * @return array{
     *     count: int,
     *     maxCount: int,
     *     canCompare: bool,
     *     category: array{id: int, name: string}|null,
     *     roomIds: array<int, int>,
     *     items: array<int, array<string, mixed>>
     * }
     *
     * @throws NotFoundHttpException
     * @throws ClientComparisonException
     */
    public function addRoom(User $user, int $roomId): array
    {
        $room = $this->roomService->publicQuery()->find($roomId);

        if (! $room) {
            throw new NotFoundHttpException(__('client/comparisons.errors.room_not_found'));
        }

        $existingRooms = $this->loadUserComparisonRooms($user);

        if ($existingRooms->contains('id', $room->id)) {
            return $this->formatPayload($existingRooms);
        }

        if ($existingRooms->count() >= self::MAX_ROOMS) {
            throw new ClientComparisonException(
                __('client/comparisons.errors.max_rooms_reached', ['max' => self::MAX_ROOMS]),
                HttpStatusCode::VALIDATION_ERROR
            );
        }

        if ($existingRooms->isNotEmpty() && (int) $existingRooms->first()->category_id !== (int) $room->category_id) {
            throw new ClientComparisonException(
                __('client/comparisons.errors.different_categories'),
                HttpStatusCode::VALIDATION_ERROR
            );
        }

        $user->comparisonRooms()->syncWithoutDetaching([$room->id]);

        return $this->getComparisons($user);
    }

    /**
     * Replace the client's saved comparison list with 1 to 4 published rooms of the same category.
     *
     * @param  array<int, int>  $roomIds
     * @return array{
     *     count: int,
     *     maxCount: int,
     *     canCompare: bool,
     *     category: array{id: int, name: string}|null,
     *     roomIds: array<int, int>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function syncRooms(User $user, array $roomIds): array
    {
        $orderedRooms = $this->roomService->loadComparisonRooms($roomIds);
        $orderedIds = $orderedRooms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();

        DB::transaction(static function () use ($user, $orderedIds): void {
            $user->comparisonRooms()->detach();
            $user->comparisonRooms()->attach($orderedIds);
        });

        return $this->formatPayload($orderedRooms);
    }

    /**
     * Remove a single room from the client's saved comparison list.
     *
     * @return array{
     *     count: int,
     *     maxCount: int,
     *     canCompare: bool,
     *     category: array{id: int, name: string}|null,
     *     roomIds: array<int, int>,
     *     items: array<int, array<string, mixed>>
     * }
     *
     * @throws NotFoundHttpException
     */
    public function removeRoom(User $user, int $roomId): array
    {
        if (! Room::query()->whereKey($roomId)->exists()) {
            throw new NotFoundHttpException(__('client/comparisons.errors.room_not_found'));
        }

        $user->comparisonRooms()->detach($roomId);

        return $this->getComparisons($user);
    }

    /**
     * Clear all rooms from the client's saved comparison list.
     *
     * @return array{
     *     count: int,
     *     maxCount: int,
     *     canCompare: bool,
     *     category: null,
     *     roomIds: array<int, int>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function clearRooms(User $user): array
    {
        $user->comparisonRooms()->detach();

        return $this->formatPayload(collect());
    }

    /**
     * Load valid published comparison rooms in insertion order, pruning any stale unpublished entries.
     *
     * @return Collection<int, Room>
     */
    private function loadUserComparisonRooms(User $user): Collection
    {
        $savedIds = $user->comparisonRooms()
            ->orderBy('comparisons.id')
            ->pluck('rooms.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($savedIds === []) {
            return collect();
        }

        $rooms = $this->roomService->comparisonBaseQuery()
            ->whereIn('id', $savedIds)
            ->get()
            ->keyBy('id');

        $staleIds = array_values(array_diff($savedIds, $rooms->keys()->map(static fn (mixed $id): int => (int) $id)->all()));
        if ($staleIds !== []) {
            $user->comparisonRooms()->detach($staleIds);
        }

        return collect($savedIds)
            ->map(static fn (int $id): ?Room => $rooms->get($id))
            ->filter()
            ->values();
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @return array{
     *     count: int,
     *     maxCount: int,
     *     canCompare: bool,
     *     category: array{id: int, name: string}|null,
     *     roomIds: array<int, int>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    private function formatPayload(Collection $rooms): array
    {
        $firstRoom = $rooms->first();
        $category = $firstRoom?->category;

        return [
            'count' => $rooms->count(),
            'maxCount' => self::MAX_ROOMS,
            'canCompare' => $rooms->count() >= 2,
            'category' => $category ? [
                'id' => (int) $category->id,
                'name' => $category->localizedName(),
            ] : null,
            'roomIds' => $rooms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all(),
            'items' => $this->roomService->buildComparisonItems($rooms),
        ];
    }
}
