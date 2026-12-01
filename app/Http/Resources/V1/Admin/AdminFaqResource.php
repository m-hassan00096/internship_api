<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\FaqStatus;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Faq
 */
class AdminFaqResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $question = $this->question ?? [];
        $questionAr = $question['ar'] ?? (is_string($question) ? $question : '');
        $questionEn = $question['en'] ?? null;

        $categoryName = $this->category?->localizedName() ?? '';
        $categoryKey = $this->category?->slug ?? '';

        $status = $this->status instanceof FaqStatus ? $this->status : FaqStatus::tryFrom((int) $this->status) ?? FaqStatus::ACTIVE;

        return [
            'id' => $this->id,
            'order' => $this->orderCode(),
            'question' => $questionAr,
            'questionEn' => $questionEn,
            'category' => $categoryName,
            'categoryKey' => $categoryKey,
            'status' => $status->toArray(),
        ];
    }
}
