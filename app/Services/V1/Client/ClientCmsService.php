<?php

namespace App\Services\V1\Client;

use App\Enums\FaqStatus;
use App\Http\Resources\V1\Client\ClientFaqResource;
use App\Models\ContactInfo;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ClientCmsService
{
    public function getContactInfo(): ContactInfo
    {
        return ContactInfo::instance();
    }

    public function getActivePageBySlug(string $slug): Page
    {
        $page = Page::active()->where('slug', $slug)->first();

        if (! $page) {
            throw new NotFoundHttpException(__('client/cms.errors.page_not_found'));
        }

        return $page;
    }

    /**
     * List active FAQs with localized categories, counts, and keyword/category filtering.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listFaqs(array $filters = []): array
    {
        $baseQuery = Faq::active()
            ->whereHas('category', fn (Builder $q): Builder => $q->where('is_active', true));

        $totalCount = (clone $baseQuery)->count();

        $categories = FaqCategory::active()
            ->withCount([
                'faqs as faqs_count' => fn (Builder $q): Builder => $q->where('status', FaqStatus::ACTIVE),
            ])
            ->whereHas('faqs', fn (Builder $q): Builder => $q->where('status', FaqStatus::ACTIVE))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (FaqCategory $category): array => [
                'id' => (int) $category->id,
                'name' => $category->localizedName(),
                'slug' => $category->slug,
                'faqsCount' => (int) ($category->faqs_count ?? 0),
            ])
            ->values()
            ->all();

        $query = clone $baseQuery;

        if (! empty($filters['categoryId'])) {
            $query->where('faq_category_id', (int) $filters['categoryId']);
        } elseif (! empty($filters['categorySlug'])) {
            $slug = trim((string) $filters['categorySlug']);
            $query->whereHas('category', fn (Builder $q): Builder => $q->where('slug', $slug));
        }

        $keyword = isset($filters['search']) ? trim((string) $filters['search']) : null;
        if ($keyword !== null && $keyword !== '') {
            $query->where(function (Builder $q) use ($keyword): void {
                $q->where('question->ar', 'like', "%{$keyword}%")
                    ->orWhere('question->en', 'like', "%{$keyword}%")
                    ->orWhere('answer->ar', 'like', "%{$keyword}%")
                    ->orWhere('answer->en', 'like', "%{$keyword}%")
                    ->orWhereHas('category', fn (Builder $cq): Builder => $cq
                        ->where('name->ar', 'like', "%{$keyword}%")
                        ->orWhere('name->en', 'like', "%{$keyword}%"));
            });
        }

        $items = $query
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return [
            'totalCount' => $totalCount,
            'filteredCount' => $items->count(),
            'categories' => $categories,
            'items' => ClientFaqResource::collection($items)->resolve(),
        ];
    }
}
