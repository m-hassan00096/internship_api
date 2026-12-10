<?php

namespace App\Http\Resources\V1\Client;

use App\Enums\RoomStatus;
use App\Enums\ShowroomStatus;
use App\Helpers\MediaUrl;
use App\Models\HomeSpace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HomeSpace
 */
class ClientMyHomeSpaceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $room = $this->relationLoaded('room') ? $this->room : null;
        $isAvailableRoom = $room !== null
            && $room->status === RoomStatus::PUBLISHED
            && $room->showroom !== null
            && $room->showroom->status === ShowroomStatus::ACTIVE;

        $activeRoom = $isAvailableRoom ? $room : null;
        $imagePath = $activeRoom?->primaryImage?->image_path
            ?? $activeRoom?->images->first()?->image_path;

        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->localizedName(),
            ] : null,
            'hasRoom' => $activeRoom !== null ? 1 : 0,
            'isIncludedInBudget' => $activeRoom !== null ? 1 : 0,
            'room' => $activeRoom ? [
                'id' => (int) $activeRoom->id,
                'name' => $activeRoom->name,
                'image' => MediaUrl::from($imagePath),
                'price' => $activeRoom->finalPrice(),
                'showroom' => $activeRoom->showroom ? [
                    'id' => (int) $activeRoom->showroom->id,
                    'name' => $activeRoom->showroom->name,
                ] : null,
            ] : null,
        ];
    }
}
