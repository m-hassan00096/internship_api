<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Room
 */
class ClientRoomCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imagePath = $this->primaryImage?->image_path
            ?? $this->images->first()?->image_path;

        $isPromoted = $this->relationLoaded('promotions') && $this->promotions->isNotEmpty();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->finalPrice(),
            'image' => MediaUrl::from($imagePath),
            'isPromoted' => $isPromoted ? 1 : 0,
            'isSaved' => ! empty($this->is_saved) ? 1 : 0,
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->localizedName(),
            ] : null,
            'showroom' => $this->showroom ? [
                'id' => $this->showroom->id,
                'name' => $this->showroom->name,
            ] : null,
            'componentsSummary' => $this->relationLoaded('components')
                ? $this->components->pluck('name')->take(4)->values()->all()
                : [],
        ];
    }
}
