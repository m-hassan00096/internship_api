<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\FaqStatus;
use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use App\Models\FaqCategory;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $categoryId = $this->input('categoryId', $this->input('category_id', $this->input('faq_category_id', $this->input('category'))));

        // If a slug or name is passed, resolve to category ID
        if ($categoryId && ! is_numeric($categoryId)) {
            $cat = FaqCategory::where('slug', $categoryId)->first();
            $categoryId = $cat?->id ?? $categoryId;
        }

        $questionAr = $this->input('questionAr', $this->input('question_ar', $this->input('question.ar', is_string($this->input('question')) ? $this->input('question') : null)));
        $questionEn = $this->input('questionEn', $this->input('question_en', $this->input('question.en')));

        $answerAr = $this->input('answerAr', $this->input('answer_ar', $this->input('answer.ar', is_string($this->input('answer')) ? $this->input('answer') : null)));
        $answerEn = $this->input('answerEn', $this->input('answer_en', $this->input('answer.en')));

        $status = $this->input('status');
        if ($status === null && $this->hasAny(['isActive', 'is_active'])) {
            $rawActive = $this->input('isActive', $this->input('is_active'));
            $status = filter_var($rawActive, FILTER_VALIDATE_BOOLEAN) ? FaqStatus::ACTIVE->value : FaqStatus::INACTIVE->value;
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

        $sortOrder = $this->input('sortOrder', $this->input('sort_order', $this->input('order')));

        $this->merge([
            'faq_category_id' => $categoryId,
            'question_ar' => $questionAr,
            'question_en' => $questionEn,
            'answer_ar' => $answerAr,
            'answer_en' => $answerEn,
            'status' => $status ?? FaqStatus::ACTIVE->value,
            'sort_order' => $sortOrder ? (int) $sortOrder : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'faq_category_id' => ['required', 'exists:faq_categories,id'],
            'question_ar' => ['required', 'string', 'max:255'],
            'question_en' => ['nullable', 'string', 'max:255'],
            'answer_ar' => ['required', 'string'],
            'answer_en' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(FaqStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'faq_category_id' => __('admin/cms.faq.attributes.category'),
            'question_ar' => __('admin/cms.faq.attributes.question_ar'),
            'question_en' => __('admin/cms.faq.attributes.question_en'),
            'answer_ar' => __('admin/cms.faq.attributes.answer_ar'),
            'answer_en' => __('admin/cms.faq.attributes.answer_en'),
            'status' => __('admin/cms.faq.attributes.status'),
            'sort_order' => __('admin/cms.faq.attributes.order'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::error(
                $validator->errors()->first(),
                HttpStatusCode::VALIDATION_ERROR
            )
        );
    }
}
