<?php

namespace App\Services\V1\Client;

use App\Enums\ReviewStatus;
use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientReviewService
{
    /**
     * Resolve the currently authenticated active client from web session or Sanctum token.
     */
    public function resolveCurrentClient(): ?User
    {
        $user = Auth::guard('web')->user() ?? Auth::guard('sanctum')->user();

        if (
            $user instanceof User
            && $user->role === UserScope::CLIENT
            && $user->user_active === UserActive::ACTIVE
        ) {
            return $user;
        }

        return null;
    }

    /**
     * Build a 5-to-1 star breakdown with counts and rounded percentages for approved reviews.
     *
     * @return array<int, array{rating: int, count: int, percentage: int}>
     */
    public function buildRatingBreakdown(Builder $approvedReviewsQuery): array
    {
        $countsByRating = (clone $approvedReviewsQuery)
            ->selectRaw('rating, COUNT(*) as aggregate_count')
            ->groupBy('rating')
            ->pluck('aggregate_count', 'rating');

        $total = (int) $countsByRating->sum();
        $breakdown = [];

        for ($stars = 5; $stars >= 1; $stars--) {
            $count = (int) ($countsByRating[$stars] ?? 0);
            $breakdown[] = [
                'rating' => $stars,
                'count' => $count,
                'percentage' => $total > 0 ? (int) round(($count / $total) * 100) : 0,
            ];
        }

        return $breakdown;
    }

    /**
     * Format the authenticated client's own review (including moderation status and rejection reason).
     *
     * @return array<string, mixed>|null
     */
    public function formatMyReview(?Review $review): ?array
    {
        if (! $review) {
            return null;
        }

        $status = $review->status instanceof ReviewStatus
            ? $review->status
            : ReviewStatus::tryFrom((int) $review->status);

        return [
            'id' => (int) $review->id,
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'rejectReason' => $review->reject_reason,
            'createdAt' => $review->created_at?->toDateString(),
            'updatedAt' => $review->updated_at?->toDateString(),
        ];
    }

    /**
     * Update an existing client review and reset it to pending moderation.
     *
     * @param  array{rating: int|numeric, comment: string}  $data
     * @return array<string, mixed>
     *
     * @throws NotFoundHttpException
     */
    public function updateReview(User $client, int $reviewId, array $data): array
    {
        $review = Review::query()
            ->where('id', $reviewId)
            ->where('user_id', $client->id)
            ->first();

        if (! $review) {
            throw new NotFoundHttpException(__('client/room.errors.review_not_found'));
        }

        $review->update([
            'rating' => (int) $data['rating'],
            'comment' => trim((string) $data['comment']),
            'status' => ReviewStatus::PENDING,
            'reject_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);

        return $this->formatMyReview($review->fresh()) ?? [];
    }

    /**
     * Delete an existing review owned by the authenticated client.
     *
     * @throws NotFoundHttpException
     */
    public function deleteReview(User $client, int $reviewId): void
    {
        $review = Review::query()
            ->where('id', $reviewId)
            ->where('user_id', $client->id)
            ->first();

        if (! $review) {
            throw new NotFoundHttpException(__('client/room.errors.review_not_found'));
        }

        $review->delete();
    }
}
