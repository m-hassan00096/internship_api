<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\PromotionStatus;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lightweight promotion representation for the vendor promotions table view.
 *
 * @mixin Promotion
 */
class PromotionListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof PromotionStatus
            ? $this->status
            : PromotionStatus::tryFrom((int) $this->status);

        return [
            'id' => $this->id,
            'promotableType' => $this->promotable_type,
            'promotable' => $this->whenLoaded('promotable', fn () => PromotionResource::formatPromotable($this->promotable)),
            'promotionType' => $this->whenLoaded('promotionType', fn () => PromotionResource::formatPromotionType($this->promotionType)),
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'isActive' => $this->isActive() ? 1 : 0,
            'createdAt' => $this->created_at?->toIso8601String(),
            'createdAtFormatted' => $this->created_at?->format('Y-m-d h:i A'),
        ];
    }
}
