<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\Room;
use App\Models\Showroom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof ReviewStatus
            ? $this->status
            : ReviewStatus::tryFrom((int) $this->status);

        $hasReply = $this->relationLoaded('reply')
            ? $this->reply !== null
            : $this->reply()->exists();

        return [
            'id' => $this->id,
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'status' => [
                'value' => $status?->value,
                'label' => $status?->label(),
            ],
            'rejectReason' => $this->when($status === ReviewStatus::REJECTED, $this->reject_reason),
            'isReplied' => $hasReply ? 1 : 0,
            'replyStatus' => [
                'value' => $hasReply ? 1 : 0,
                'key' => $hasReply ? 'replied' : 'pending',
                'label' => $hasReply
                    ? __('vendor/review.reply_status.replied')
                    : __('vendor/review.reply_status.pending'),
            ],
            'customer' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name ?: ($this->user->phone ?? ''),
                ];
            }),
            'reviewable' => $this->whenLoaded('reviewable', function () {
                if ($this->reviewable instanceof Room) {
                    return [
                        'type' => 'room',
                        'id' => $this->reviewable->id,
                        'name' => $this->reviewable->name,
                    ];
                }

                if ($this->reviewable instanceof Showroom) {
                    return [
                        'type' => 'showroom',
                        'id' => $this->reviewable->id,
                        'name' => $this->reviewable->name,
                    ];
                }

                return null;
            }),
            'reply' => new ReviewReplyResource($this->whenLoaded('reply')),
            'createdAt' => $this->created_at?->toISOString(),
            'createdAtFormatted' => $this->created_at?->format('Y-m-d h:i A'),
        ];
    }
}
