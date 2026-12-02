<?php

namespace App\Http\Resources\V1\Vendor;

use App\Enums\PackageStatus;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Lightweight package representation for the vendor packages table view.
 *
 * @mixin Package
 */
class PackageListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof PackageStatus
            ? $this->status
            : PackageStatus::tryFrom((int) $this->status);

        $imageUrl = $this->image_path
            ? (str_starts_with($this->image_path, 'http') ? $this->image_path : Storage::url($this->image_path))
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'image' => $imageUrl,
            'roomsCount' => (int) ($this->rooms_count ?? 0),
            'price' => ! is_null($this->price) ? (float) $this->price : null,
            'status' => [
                'value' => $status?->value,
                'name' => $status?->name,
                'label' => $status?->label(),
            ],
            'updatedAt' => $this->updated_at?->diffForHumans(),
            'updatedAtFormatted' => $this->updated_at?->format('Y-m-d h:i A'),
        ];
    }
}
