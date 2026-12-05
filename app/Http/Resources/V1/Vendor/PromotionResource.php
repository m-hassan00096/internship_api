<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\PromotionStatus;
use App\Models\Package;
use App\Models\Promotion;
use App\Models\PromotionType;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Promotion
 */
class PromotionResource extends JsonResource
{
    /**
     * Format the promotable room or package consistently across promotion resources.
     *
     * @return array<string, mixed>|null
     */
    public static function formatPromotable(mixed $promotable): ?array
    {
        if ($promotable instanceof Room) {
            $path = $promotable->primaryImage?->image_path;

            return [
                'type' => 'room',
                'id' => $promotable->id,
                'name' => $promotable->name,
                'sku' => $promotable->sku,
                'image' => $path ? (str_starts_with($path, 'http') ? $path : Storage::url($path)) : null,
            ];
        }

        if ($promotable instanceof Package) {
            $path = $promotable->image_path;

            return [
                'type' => 'package',
                'id' => $promotable->id,
                'name' => $promotable->name,
                'sku' => $promotable->sku,
                'image' => $path ? (str_starts_with($path, 'http') ? $path : Storage::url($path)) : null,
            ];
        }

        return null;
    }

    /**
     * Format the promotion type summary cleanly.
     *
     * @return array<string, mixed>|null
     */
    public static function formatPromotionType(?PromotionType $type): ?array
    {
        if (! $type) {
            return null;
        }

        $placementKey = 'vendor/promotion.placements.'.$type->placement;

        return [
            'id' => $type->id,
            'name' => $type->localizedName(),
            'placement' => $type->placement,
            'placementLabel' => Lang::has($placementKey) ? __($placementKey) : $type->placement,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof PromotionStatus
            ? $this->status
            : PromotionStatus::tryFrom((int) $this->status);

        $remainingDays = null;
        if ($status === PromotionStatus::ACTIVE && $this->ends_at) {
            $remainingDays = (int) max(0, now()->startOfDay()->diffInDays($this->ends_at->copy()->startOfDay(), false));
        }

        return [
            'id' => $this->id,
            'promotableType' => $this->promotable_type,
            'promotableId' => (int) $this->promotable_id,
            'promotable' => $this->whenLoaded('promotable', fn () => self::formatPromotable($this->promotable)),
            'promotionType' => $this->whenLoaded('promotionType', fn () => self::formatPromotionType($this->promotionType)),
            'days' => (int) $this->days,
            'remainingDays' => $this->when($remainingDays !== null, $remainingDays),
            'dailyPrice' => (float) $this->daily_price,
            'totalAmount' => (float) $this->total_amount,
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'isActive' => $this->isActive() ? 1 : 0,
            'startsAt' => $this->when($this->starts_at !== null, fn () => $this->starts_at?->toIso8601String()),
            'startsAtFormatted' => $this->when($this->starts_at !== null, fn () => $this->starts_at?->format('Y-m-d h:i A')),
            'endsAt' => $this->when($this->ends_at !== null, fn () => $this->ends_at?->toIso8601String()),
            'endsAtFormatted' => $this->when($this->ends_at !== null, fn () => $this->ends_at?->format('Y-m-d h:i A')),
            'rejectReason' => $this->when(
                $status === PromotionStatus::REJECTED && ! empty($this->reject_reason),
                $this->reject_reason
            ),
            'createdAt' => $this->created_at?->toIso8601String(),
            'createdAtFormatted' => $this->created_at?->format('Y-m-d h:i A'),
        ];
    }
}
