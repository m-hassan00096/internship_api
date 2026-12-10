<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\ClientShowroomIndexRequest;
use App\Http\Requests\V1\Client\StoreShowroomReviewRequest;
use App\Models\User;
use App\Services\V1\Client\ClientShowroomService;
use Illuminate\Http\JsonResponse;

class ShowroomController extends Controller
{
    public function __construct(
        private ClientShowroomService $showroomService
    ) {}

    /**
     * List active showrooms with search, location, rating, verification, and sorting.
     */
    public function index(ClientShowroomIndexRequest $request): JsonResponse
    {
        return ApiResponse::success(
            $this->showroomService->listShowrooms($request->validated())
        );
    }

    /**
     * Show full showroom portfolio overview by slug or ID.
     */
    public function show(string $showroom): JsonResponse
    {
        return ApiResponse::success(
            $this->showroomService->getShowroomPortfolio($showroom)
        );
    }

    /**
     * Submit a client review for the specified showroom.
     */
    public function storeReview(StoreShowroomReviewRequest $request, string $showroom): JsonResponse
    {
        /** @var User $client */
        $client = $request->user('web');

        return ApiResponse::success(
            $this->showroomService->storeReview($client, $showroom, $request->validated()),
            __('client/showroom.messages.review_submitted'),
            HttpStatusCode::CREATED
        );
    }
}
