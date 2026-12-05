<?php

namespace App\Http\Resources\V1\Client;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lightweight room comparison preview for the home page table widget.
 *
 * @mixin Room
 */
class ClientHomeComparisonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $components = $this->relationLoaded('components') ? $this->components : collect();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'showroom' => $this->showroom ? [
                'id' => $this->showroom->id,
                'name' => $this->showroom->name,
            ] : null,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->localizedName(),
            ] : null,
            'price' => $this->finalPrice(),
            'materials' => ClientComparisonRoomResource::extractMaterials($components),
            'componentsSummary' => ClientComparisonRoomResource::extractComponentsSummary($components),
            'warranty' => $this->warranty,
            'ratingAvg' => round((float) ($this->reviews_avg ?? 0), 1),
            'reviewsCount' => (int) ($this->reviews_count ?? 0),
        ];
    }
}
