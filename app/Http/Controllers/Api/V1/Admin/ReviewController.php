<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Helpers\CsvResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\ListAdminReviewsRequest;
use App\Http\Requests\V1\Admin\UpdateReviewStatusRequest;
use App\Http\Resources\V1\Admin\AdminReviewDetailResource;
use App\Models\Review;
use App\Services\V1\Admin\AdminReviewService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewController extends Controller
{
    public function __construct(
        private AdminReviewService $reviewService
    ) {}

    /**
     * Display a listing of reviews with platform KPIs, filters, and pagination.
     */
    public function index(ListAdminReviewsRequest $request): JsonResponse
    {
        $data = $this->reviewService->getReviewsList($request->validated());

        return ApiResponse::success($data, __('admin/review.messages.fetched'));
    }

    /**
     * Export filtered reviews report as CSV.
     */
    public function export(ListAdminReviewsRequest $request): StreamedResponse
    {
        $reviews = $this->reviewService->exportReviews($request->validated());

        $headers = [
            'ID',
            'Showroom',
            'Customer',
            'Target Type',
            'Target Name',
            'Rating',
            'Comment',
            'Status',
            'Reply',
            'Created At',
        ];

        $rows = $reviews->map(static fn (Review $review): array => [
            $review->id,
            $review->showroom?->name ?? '',
            $review->user?->name ?? $review->user?->phone ?? '',
            $review->reviewable_type,
            $review->reviewable?->name ?? '',
            $review->rating,
            $review->comment,
            $review->status?->name ?? (string) $review->status,
            $review->reply?->reply ?? '',
            $review->created_at?->toDateTimeString() ?? '',
        ]);

        return CsvResponse::download('admin-reviews-'.now()->format('Y-m-d').'.csv', $headers, $rows);
    }

    /**
     * Display the specified review details.
     */
    public function show(int $id): JsonResponse
    {
        $review = $this->reviewService->getReviewDetail($id);

        return ApiResponse::success(
            new AdminReviewDetailResource($review),
            __('admin/review.messages.detail_fetched')
        );
    }

    /**
     * Update review status (approve, hide, reject, pending).
     */
    public function updateStatus(UpdateReviewStatusRequest $request, int $id): JsonResponse
    {
        $review = $this->reviewService->updateReviewStatus(
            $id,
            $request->validated('status'),
            $request->validated('rejectReason'),
            $request->user()
        );

        return ApiResponse::success(
            new AdminReviewDetailResource($review),
            __('admin/review.messages.status_updated')
        );
    }
}
