<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\ShowroomStatus;
use App\Helpers\MediaUrl;
use App\Models\Showroom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Showroom
 */
class ShowroomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof ShowroomStatus
            ? $this->status
            : ShowroomStatus::tryFrom((int) $this->status);

        $logoUrl = MediaUrl::from($this->logo);

        $coverUrl = MediaUrl::from($this->cover_image);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'bio' => $this->bio,
            'logo' => $logoUrl,
            'coverImage' => $coverUrl,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'businessType' => $this->whenLoaded('businessType', function (): ?array {
                if (! $this->businessType) {
                    return null;
                }

                return [
                    'id' => $this->businessType->id,
                    'name' => $this->businessType->localizedName(),
                ];
            }),
            'isVerified' => $this->isVerified() ? 1 : 0,
        ];
    }
}
