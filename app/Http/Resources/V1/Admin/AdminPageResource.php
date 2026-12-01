<?php

namespace App\Http\Resources\V1\Admin;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Page
 */
class AdminPageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $title = $this->title ?? [];
        $titleAr = $title['ar'] ?? (is_string($title) ? $title : '');
        $titleEn = $title['en'] ?? '';

        $content = $this->content ?? [];
        $documentCode = $content['documentCode'] ?? '';
        $lastUpdatedDate = $content['lastUpdatedDate'] ?? '';

        $rawSectionsAr = $content['sections']['ar'] ?? [];
        $sectionsAr = array_map(function (array $s): array {
            $text = $s['content'] ?? '';

            return [
                'order' => (int) ($s['order'] ?? 1),
                'title' => $s['title'] ?? '',
                'content' => $text,
                'charCount' => mb_strlen($text),
            ];
        }, $rawSectionsAr);

        $rawSectionsEn = $content['sections']['en'] ?? [];
        $sectionsEn = array_map(function (array $s): array {
            $text = $s['content'] ?? '';

            return [
                'order' => (int) ($s['order'] ?? 1),
                'title' => $s['title'] ?? '',
                'content' => $text,
                'charCount' => mb_strlen($text),
            ];
        }, $rawSectionsEn);

        $status = $this->status instanceof PageStatus
            ? $this->status
            : PageStatus::tryFrom((int) $this->status) ?? PageStatus::ACTIVE;

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->localizedTitle(),
            'titleAr' => $titleAr,
            'titleEn' => $titleEn,
            'documentCode' => $documentCode,
            'lastUpdatedDate' => $lastUpdatedDate,
            'sectionsCount' => max(count($sectionsAr), count($sectionsEn)),
            'sections' => [
                'ar' => $sectionsAr,
                'en' => $sectionsEn,
            ],
            'status' => $status->toArray(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
