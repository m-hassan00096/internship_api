<?php

namespace App\Http\Controllers\Api\V1\Vendor;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Helpers\CsvResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Vendor\ListVendorReviewsRequest;
use App\Http\Requests\V1\Vendor\StoreReviewReplyRequest;
use App\Http\Requests\V1\Vendor\UpdateReviewReplyRequest;
use App\Http\Resources\V1\Vendor\ReviewReplyResource;
use App\Http\Resources\V1\Vendor\ReviewResource;
use App\Models\Review;
use App\Services\V1\Vendor\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewController extends Controller
{
    public function __construct(
        private ReviewService $service
    ) {}

    /**
     * استعراض قائمة تقييمات المعرض
     */
    public function index(ListVendorReviewsRequest $request): JsonResponse
    {
        $reviews = $this->service->listReviews(
            $request->user(),
            $request->validated()
        );

        return ApiResponse::success([
            'items' => ReviewResource::collection($reviews->getCollection()),
            'pagination' => [
                'currentPage' => $reviews->currentPage(),
                'lastPage' => $reviews->lastPage(),
                'perPage' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
        ]);
    }

    /**
     * تصدير تقييمات المعرض كملف CSV
     */
    public function export(ListVendorReviewsRequest $request): StreamedResponse
    {
        $reviews = $this->service->exportReviews($request->user(), $request->validated());

        $headers = [
            'ID',
            'Customer',
            'Target Type',
            'Target Name',
            'Rating',
            'Comment',
            'Status',
            'Reply',
            'Replied At',
            'Created At',
        ];

        $rows = $reviews->map(static fn (Review $review): array => [
            $review->id,
            $review->user?->name ?? $review->user?->phone ?? '',
            $review->reviewable_type,
            $review->reviewable?->name ?? '',
            $review->rating,
            $review->comment,
            $review->status?->name ?? (string) $review->status,
            $review->reply?->reply ?? '',
            $review->reply?->created_at?->toDateTimeString() ?? '',
            $review->created_at?->toDateTimeString() ?? '',
        ]);

        return CsvResponse::download('vendor-reviews-'.now()->format('Y-m-d').'.csv', $headers, $rows);
    }

    /**
     * إحصائيات تقييمات المعرض ومتوسط النجوم
     */
    public function stats(Request $request): JsonResponse
    {
        $stats = $this->service->getStats($request->user());

        return ApiResponse::success($stats);
    }

    /**
     * تفاصيل تقييم محدد مع الرد
     */
    public function show(Request $request, int $review): JsonResponse
    {
        $reviewModel = $this->service->getReview($request->user(), $review);

        return ApiResponse::success(
            new ReviewResource($reviewModel)
        );
    }

    /**
     * إضافة رد من المعرض على التقييم
     */
    public function storeReply(StoreReviewReplyRequest $request, int $review): JsonResponse
    {
        $reply = $this->service->replyToReview(
            $request->user(),
            $review,
            $request->validated()
        );

        return ApiResponse::success(
            new ReviewReplyResource($reply),
            __('vendor/review.messages.replied'),
            HttpStatusCode::CREATED
        );
    }

    /**
     * تعديل رد المعرض على التقييم
     */
    public function updateReply(UpdateReviewReplyRequest $request, int $review): JsonResponse
    {
        $reply = $this->service->updateReply(
            $request->user(),
            $review,
            $request->validated()
        );

        return ApiResponse::success(
            new ReviewReplyResource($reply),
            __('vendor/review.messages.reply_updated')
        );
    }

    /**
     * حذف رد المعرض
     */
    public function deleteReply(Request $request, int $review): JsonResponse
    {
        $this->service->deleteReply($request->user(), $review);

        return ApiResponse::success(
            null,
            __('vendor/review.messages.reply_deleted')
        );
    }
}
