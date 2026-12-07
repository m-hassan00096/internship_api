<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Category taxonomy card representation for the Categories index page.
 *
 * @mixin Category
 */
class ClientCategoryTaxonomyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->localizedName(),
            'englishName' => $this->localizedName('en'),
            'slug' => $this->slug,
            'image' => MediaUrl::from($this->image_path),
            'roomsCount' => (int) ($this->rooms_count ?? 0),
            'tags' => $this->taxonomy_tags ?? [],
            'extraTagsCount' => (int) ($this->extra_tags_count ?? 0),
        ];
    }
}
