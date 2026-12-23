<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\SyncComparisonRequest;
use App\Models\User;
use App\Services\V1\Client\ClientComparisonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComparisonController extends Controller
{
    public function __construct(
        private ClientComparisonService $comparisonService
    ) {}

    /**
     * Add a published room to the authenticated client's comparison list.
     */
    public function store(Request $request, int $room): JsonResponse
    {
        return ApiResponse::success(
            $this->comparisonService->addRoom($this->resolveClient($request), $room),
            __('client/comparisons.messages.added')
        );
    }

    /**
     * Replace/sync the authenticated client's saved comparison rooms.
     */
    public function sync(SyncComparisonRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return ApiResponse::success(
            $this->comparisonService->syncRooms($this->resolveClient($request), $validated['roomIds']),
            __('client/comparisons.messages.synced')
        );
    }

    /**
     * Remove a single room from the authenticated client's comparison list.
     */
    public function destroy(Request $request, int $room): JsonResponse
    {
        return ApiResponse::success(
            $this->comparisonService->removeRoom($this->resolveClient($request), $room),
            __('client/comparisons.messages.removed')
        );
    }

    /**
     * Clear all rooms from the authenticated client's comparison list.
     */
    public function clear(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->comparisonService->clearRooms($this->resolveClient($request)),
            __('client/comparisons.messages.cleared')
        );
    }

    private function resolveClient(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
