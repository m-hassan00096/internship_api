<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\CompareRoomsRequest;
use App\Services\V1\Client\ClientRoomService;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function __construct(
        private ClientRoomService $roomService
    ) {}

    /**
     * Side-by-side comparison for selected rooms.
     */
    public function compare(CompareRoomsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return ApiResponse::success(
            $this->roomService->compareRooms($validated['roomIds'])
        );
    }
}
