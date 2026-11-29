<?php

namespace App\Services\V1\Admin;

use App\Enums\FaqStatus;
use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Http\Resources\V1\Admin\AdminFaqResource;
use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;

class AdminFaqService
{
    /**
     * Get paginated FAQs with search, category, and status filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getFaqs(array $filters = []): array
    {
        $query = Faq::query()->with('category');

        $this->applyFilters($query, $filters);

        $perPage = (int) ($filters['perPage'] ?? 10);
        $paginator = $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc')->paginate($perPage);

        return [
            'items' => AdminFaqResource::collection($paginator->getCollection()),
            'pagination' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * Get active FAQ categories.
     *
     * @return Collection<int, FaqCategory>
     */
    public function getCategories(): Collection
    {
        return FaqCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get();
    }

    /**
     * Get single FAQ by ID.
     */
    public function getFaq(int $id): Faq
    {
        $faq = Faq::with('category')->find($id);

        if (! $faq) {
            throw new HttpResponseException(
                ApiResponse::error(__('admin/cms.faq.errors.not_found'), HttpStatusCode::NOT_FOUND)
            );
        }

        return $faq;
    }

    /**
     * Create a new FAQ.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFaq(array $data): Faq
    {
        $sortOrder = $data['sort_order'] ?? null;
        if (! $sortOrder) {
            $sortOrder = ((int) Faq::max('sort_order')) + 1;
        }

        $question = [
            'ar' => $data['question_ar'] ?? '',
            'en' => $data['question_en'] ?? '',
        ];

        $answer = [
            'ar' => $data['answer_ar'] ?? '',
            'en' => $data['answer_en'] ?? '',
        ];

        $status = $data['status'] ?? FaqStatus::ACTIVE;
        if (! ($status instanceof FaqStatus)) {
            $status = FaqStatus::tryFrom((int) $status) ?? FaqStatus::ACTIVE;
        }

        return Faq::create([
            'faq_category_id' => $data['faq_category_id'],
            'question' => $question,
            'answer' => $answer,
            'sort_order' => $sortOrder,
            'status' => $status,
        ]);
    }

    /**
     * Update an existing FAQ.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFaq(int $id, array $data): Faq
    {
        $faq = $this->getFaq($id);

        $payload = [];

        if (isset($data['faq_category_id'])) {
            $payload['faq_category_id'] = $data['faq_category_id'];
        }

        if (isset($data['question_ar']) || isset($data['question_en'])) {
            $currentQuestion = $faq->question ?? [];
            $payload['question'] = [
                'ar' => $data['question_ar'] ?? ($currentQuestion['ar'] ?? ''),
                'en' => array_key_exists('question_en', $data) ? $data['question_en'] : ($currentQuestion['en'] ?? ''),
            ];
        }

        if (isset($data['answer_ar']) || isset($data['answer_en'])) {
            $currentAnswer = $faq->answer ?? [];
            $payload['answer'] = [
                'ar' => $data['answer_ar'] ?? ($currentAnswer['ar'] ?? ''),
                'en' => array_key_exists('answer_en', $data) ? $data['answer_en'] : ($currentAnswer['en'] ?? ''),
            ];
        }

        if (isset($data['status'])) {
            $status = $data['status'];
            $payload['status'] = $status instanceof FaqStatus
                ? $status
                : FaqStatus::tryFrom((int) $status) ?? FaqStatus::ACTIVE;
        }

        if (isset($data['sort_order'])) {
            $payload['sort_order'] = (int) $data['sort_order'];
        }

        if (! empty($payload)) {
            $faq->update($payload);
        }

        return $faq->fresh('category');
    }

    /**
     * Toggle or update FAQ status.
     */
    public function toggleStatus(int $id, FaqStatus|int|bool|null $newStatus = null): Faq
    {
        $faq = $this->getFaq($id);

        if ($newStatus === null) {
            $statusToSet = $faq->status === FaqStatus::ACTIVE ? FaqStatus::INACTIVE : FaqStatus::ACTIVE;
        } elseif ($newStatus instanceof FaqStatus) {
            $statusToSet = $newStatus;
        } elseif (is_bool($newStatus)) {
            $statusToSet = $newStatus ? FaqStatus::ACTIVE : FaqStatus::INACTIVE;
        } else {
            $statusToSet = FaqStatus::tryFrom((int) $newStatus) ?? FaqStatus::ACTIVE;
        }

        $faq->update(['status' => $statusToSet]);

        return $faq->fresh('category');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $searchDigits = preg_replace('/[^0-9]/', '', $search);

            $query->where(function (Builder $q) use ($search, $searchDigits): void {
                if ($searchDigits !== '') {
                    $q->where('sort_order', (int) $searchDigits)
                        ->orWhere('id', (int) $searchDigits);
                }

                $q->orWhere('question->ar', 'like', "%{$search}%")
                    ->orWhere('question->en', 'like', "%{$search}%")
                    ->orWhere('answer->ar', 'like', "%{$search}%")
                    ->orWhere('answer->en', 'like', "%{$search}%")
                    ->orWhereHas('category', function (Builder $cq) use ($search): void {
                        $cq->where('name->ar', 'like', "%{$search}%")
                            ->orWhere('name->en', 'like', "%{$search}%")
                            ->orWhere('slug', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['category'])) {
            $category = trim((string) $filters['category']);
            if (is_numeric($category)) {
                $query->where('faq_category_id', (int) $category);
            } else {
                $query->whereHas('category', function (Builder $cq) use ($category): void {
                    $cq->where('slug', $category)
                        ->orWhere('name->ar', 'like', "%{$category}%")
                        ->orWhere('name->en', 'like', "%{$category}%");
                });
            }
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $rawStatus = $filters['status'];
            if ($rawStatus === 'active' || $rawStatus === 'ACTIVE' || $rawStatus === '1' || $rawStatus === 1 || $rawStatus === true) {
                $query->where('status', FaqStatus::ACTIVE);
            } elseif ($rawStatus === 'inactive' || $rawStatus === 'INACTIVE' || $rawStatus === '0' || $rawStatus === 0 || $rawStatus === false) {
                $query->where('status', FaqStatus::INACTIVE);
            }
        }
    }
}
