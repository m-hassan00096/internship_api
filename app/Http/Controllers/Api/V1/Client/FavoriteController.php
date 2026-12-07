<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ClientFavoriteIndexRequest;
use App\Models\User;
use App\Services\V1\Client\ClientFavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(
        private ClientFavoriteService $favoriteService
    ) {}

    /**
     * List authenticated client's favorite rooms with filtering, sorting, and pagination.
     */
    public function index(ClientFavoriteIndexRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->favoriteService->listFavorites(
                $this->resolveClient($request),
                $request->validated()
            )
        );
    }

    /**
     * Add a published room to the client's favorites list.
     */
    public function store(Request $request, int $room): JsonResponse
    {
        return ApiResponse::success(
            $this->favoriteService->addFavorite($this->resolveClient($request), $room),
            __('client/favorites.messages.added')
        );
    }

    /**
     * Remove a room from the client's favorites list.
     */
    public function destroy(Request $request, int $room): JsonResponse
    {
        return ApiResponse::success(
            $this->favoriteService->removeFavorite($this->resolveClient($request), $room),
            __('client/favorites.messages.removed')
        );
    }

    /**
     * Retrieve the authenticated web client user instance.
     */
    private function resolveClient(Request $request): User
    {
        /** @var User $user */
        $user = $request->user('web');

        return $user;
    }
}
