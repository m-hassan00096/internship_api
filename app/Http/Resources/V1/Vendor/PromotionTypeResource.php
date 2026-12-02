<?php

namespace App\Http\Resources\V1\Vendor;

use App\Models\PromotionType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Lang;

/**
 * @mixin PromotionType
 */
class PromotionTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $placementKey = 'vendor/promotion.placements.'.$this->placement;

        return [
            'id' => $this->id,
            'name' => $this->localizedName(),
            'placement' => $this->placement,
            'placementLabel' => Lang::has($placementKey) ? __($placementKey) : $this->placement,
            'dailyPrice' => (float) $this->daily_price,
            'isActive' => $this->is_active ? 1 : 0,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
