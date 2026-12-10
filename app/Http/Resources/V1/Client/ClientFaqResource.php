<?php

namespace App\Http\Resources\V1\Client;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Localized FAQ item formatted for the Client Help Center / FAQ page.
 *
 * @mixin Faq
 */
class ClientFaqResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'orderCode' => $this->orderCode(),
            'sortOrder' => (int) $this->sort_order,
            'question' => $this->localizedQuestion(),
            'answer' => $this->localizedAnswer(),
            'category' => $this->category ? [
                'id' => (int) $this->category->id,
                'name' => $this->category->localizedName(),
                'slug' => $this->category->slug,
            ] : null,
        ];
    }
}
