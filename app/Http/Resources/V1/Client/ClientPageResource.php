<?php

namespace App\Http\Resources\V1\Client;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Page
 */
class ClientPageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();
        $content = $this->content ?? [];
        $allSections = $content['sections'] ?? [];

        $localizedSections = $allSections[$locale]
            ?? $allSections['ar']
            ?? $allSections['en']
            ?? [];

        $sections = collect($localizedSections)
            ->sortBy(static fn (array $section): int => (int) ($section['order'] ?? 0))
            ->map(static fn (array $section): array => [
                'order' => (int) ($section['order'] ?? 1),
                'title' => (string) ($section['title'] ?? ''),
                'content' => (string) ($section['content'] ?? ''),
            ])
            ->values()
            ->all();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->localizedTitle($locale),
            'documentCode' => $content['documentCode'] ?? null,
            'lastUpdatedDate' => $content['lastUpdatedDate'] ?? null,
            'sections' => $sections,
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'updatedAtFormatted' => $this->updated_at?->format('Y-m-d h:i A'),
        ];
    }
}
