<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\FaqStatus;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Faq
 */
class AdminFaqDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $question = $this->question ?? [];
        $answer = $this->answer ?? [];
        $status = $this->status instanceof FaqStatus ? $this->status : FaqStatus::tryFrom((int) $this->status) ?? FaqStatus::ACTIVE;

        return [
            'id' => $this->id,
            'categoryId' => $this->faq_category_id,
            'categoryName' => $this->category?->localizedName() ?? '',
            'categorySlug' => $this->category?->slug ?? '',
            'questionAr' => $question['ar'] ?? (is_string($question) ? $question : ''),
            'questionEn' => $question['en'] ?? '',
            'answerAr' => $answer['ar'] ?? (is_string($answer) ? $answer : ''),
            'answerEn' => $answer['en'] ?? '',
            'order' => (int) $this->sort_order,
            'orderCode' => $this->orderCode(),
            'status' => $status->toArray(),
        ];
    }
}
