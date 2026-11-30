<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\FaqStatus;
use App\Models\FaqCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $categoryId = $this->input('categoryId');

        if ($categoryId && ! is_numeric($categoryId)) {
            $cat = FaqCategory::where('slug', $categoryId)->first();
            $categoryId = $cat?->id ?? $categoryId;
        }

        $status = $this->input('status');
        if ($status === null && $this->has('isActive')) {
            $status = filter_var($this->input('isActive'), FILTER_VALIDATE_BOOLEAN)
                ? FaqStatus::ACTIVE->value
                : FaqStatus::INACTIVE->value;
        } elseif (is_string($status)) {
            $upper = strtoupper(trim($status));
            if ($upper === 'ACTIVE') {
                $status = FaqStatus::ACTIVE->value;
            } elseif ($upper === 'INACTIVE') {
                $status = FaqStatus::INACTIVE->value;
            } elseif (is_numeric($status)) {
                $status = (int) $status;
            }
        } elseif (is_bool($status)) {
            $status = $status ? FaqStatus::ACTIVE->value : FaqStatus::INACTIVE->value;
        }

        $sortOrder = $this->input('sortOrder');

        $this->merge([
            'categoryId' => $categoryId,
            'status' => $status ?? FaqStatus::ACTIVE->value,
            'sortOrder' => $sortOrder ? (int) $sortOrder : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categoryId' => ['required', 'exists:faq_categories,id'],
            'questionAr' => ['required', 'string', 'max:255'],
            'questionEn' => ['nullable', 'string', 'max:255'],
            'answerAr' => ['required', 'string'],
            'answerEn' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(FaqStatus::class)],
            'sortOrder' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'categoryId' => __('admin/cms.faq.attributes.category'),
            'questionAr' => __('admin/cms.faq.attributes.question_ar'),
            'questionEn' => __('admin/cms.faq.attributes.question_en'),
            'answerAr' => __('admin/cms.faq.attributes.answer_ar'),
            'answerEn' => __('admin/cms.faq.attributes.answer_en'),
            'status' => __('admin/cms.faq.attributes.status'),
            'sortOrder' => __('admin/cms.faq.attributes.order'),
        ];
    }
}
