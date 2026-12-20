<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Client\UpdateClientReviewRequest;
use App\Models\User;
use App\Services\V1\Client\ClientReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private ClientReviewService $reviewService
    ) {}

    /**
     * Update an existing review owned by the authenticated client and resubmit for moderation.
     */
    public function update(UpdateClientReviewRequest $request, int $review): JsonResponse
    {
        /** @var User $client */
        $client = $request->user();

        return ApiResponse::success(
            $this->reviewService->updateReview($client, $review, $request->validated()),
            __('client/room.messages.review_updated')
        );
    }

    /**
     * Delete a review owned by the authenticated client.
     */
    public function destroy(Request $request, int $review): JsonResponse
    {
        /** @var User $client */
        $client = $request->user();

        $this->reviewService->deleteReview($client, $review);

        return ApiResponse::success(
            null,
            __('client/room.messages.review_deleted')
        );
    }
}
