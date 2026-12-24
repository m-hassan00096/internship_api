<?php

namespace App\Http\Resources\V1\Vendor;

use App\Helpers\MediaUrl;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->localizedName(),
            'slug' => $this->slug,
            'image' => MediaUrl::from($this->image_path),
            'isActive' => $this->is_active ? 1 : 0,
            'sortOrder' => (int) $this->sort_order,
        ];
    }
}
