<?php

namespace App\Services\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Enums\PageStatus;
use App\Helpers\ApiResponse;
use App\Models\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;

class AdminPageService
{
    /**
     * @return Collection<int, Page>
     */
    public function getPages(): Collection
    {
        return Page::query()->orderBy('id', 'asc')->get();
    }

    public function getPage(string $slug): Page
    {
        $page = Page::where('slug', $slug)->first();

        if (! $page) {
            throw new HttpResponseException(
                ApiResponse::error(__('admin/cms.pages.errors.not_found'), HttpStatusCode::NOT_FOUND)
            );
        }

        return $page;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePage(string $slug, array $data): Page
    {
        $page = $this->getPage($slug);

        $payload = [];

        if (isset($data['titleAr']) || isset($data['titleEn'])) {
            $currentTitle = $page->title ?? [];
            $payload['title'] = [
                'ar' => $data['titleAr'] ?? ($currentTitle['ar'] ?? ''),
                'en' => array_key_exists('titleEn', $data) ? $data['titleEn'] : ($currentTitle['en'] ?? ''),
            ];
        }

        $currentContent = $page->content ?? [];
        $contentChanged = false;

        if (isset($data['documentCode'])) {
            $currentContent['documentCode'] = $data['documentCode'];
            $contentChanged = true;
        }

        if (isset($data['lastUpdatedDate'])) {
            $currentContent['lastUpdatedDate'] = $data['lastUpdatedDate'];
            $contentChanged = true;
        }

        if (isset($data['sections'])) {
            $currentContent['sections'] = $data['sections'];
            $contentChanged = true;
        }

        if ($contentChanged) {
            $payload['content'] = $currentContent;
        }

        if (isset($data['status'])) {
            $status = $data['status'];
            $payload['status'] = $status instanceof PageStatus
                ? $status
                : PageStatus::tryFrom((int) $status) ?? PageStatus::ACTIVE;
        }

        if (! empty($payload)) {
            $page->update($payload);
        }

        return $page->fresh();
    }

    public function toggleStatus(string $slug, PageStatus|int|bool|null $newStatus = null): Page
    {
        $page = $this->getPage($slug);

        if ($newStatus === null) {
            $statusToSet = $page->status === PageStatus::ACTIVE ? PageStatus::INACTIVE : PageStatus::ACTIVE;
        } elseif ($newStatus instanceof PageStatus) {
            $statusToSet = $newStatus;
        } elseif (is_bool($newStatus)) {
            $statusToSet = $newStatus ? PageStatus::ACTIVE : PageStatus::INACTIVE;
        } else {
            $statusToSet = PageStatus::tryFrom((int) $newStatus) ?? PageStatus::ACTIVE;
        }

        $page->update(['status' => $statusToSet]);

        return $page->fresh();
    }
}
