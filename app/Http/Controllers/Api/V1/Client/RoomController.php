<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ClientRoomIndexRequest;
use App\Http\Requests\V1\Client\CompareRoomsRequest;
use App\Http\Requests\V1\Client\StoreRoomReviewRequest;
use App\Models\User;
use App\Services\V1\Client\ClientComparisonService;
use App\Services\V1\Client\ClientRoomService;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function __construct(
        private ClientRoomService $roomService,
        private ClientComparisonService $comparisonService
    ) {}

    /**
     * List published rooms with sidebar filter counts, search, price range, location, and sorting.
     */
    public function index(ClientRoomIndexRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->roomService->listRooms($request->validated())
        );
    }

    /**
     * Side-by-side comparison for selected rooms, or saved comparison rooms for authenticated clients.
     */
    public function compare(CompareRoomsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! empty($validated['roomIds'])) {
            return ApiResponse::success(
                $this->roomService->compareRooms($validated['roomIds'])
            );
        }

        $client = $request->authenticatedClient();

        return ApiResponse::success(
            $client !== null ? $this->comparisonService->getSavedComparisonItems($client) : []
        );
    }

    /**
     * Show full room specifications, showroom details, approved reviews, packages, and related rooms.
     */
    public function show(int $room): JsonResponse
    {
        return ApiResponse::success(
            $this->roomService->getRoomDetails($room)
        );
    }

    /**
     * Submit a client review for the specified published room.
     */
    public function storeReview(StoreRoomReviewRequest $request, int $room): JsonResponse
    {
        /** @var User $client */
        $client = $request->user();

        return ApiResponse::success(
            $this->roomService->storeReview($client, $room, $request->validated()),
            __('client/room.messages.review_submitted'),
            HttpStatusCode::CREATED
        );
    }
}
