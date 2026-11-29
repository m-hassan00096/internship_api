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

class UpdateFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->hasAny(['categoryId', 'category_id', 'faq_category_id', 'category'])) {
            $catVal = $this->input('categoryId', $this->input('category_id', $this->input('faq_category_id', $this->input('category'))));
            if ($catVal && ! is_numeric($catVal)) {
                $cat = FaqCategory::where('slug', $catVal)->first();
                $catVal = $cat?->id ?? $catVal;
            }
            $data['faq_category_id'] = $catVal;
        }

        if ($this->hasAny(['questionAr', 'question_ar', 'question.ar'])) {
            $data['question_ar'] = $this->input('questionAr', $this->input('question_ar', $this->input('question.ar')));
        } elseif ($this->has('question') && is_string($this->input('question'))) {
            $data['question_ar'] = $this->input('question');
        }

        if ($this->hasAny(['questionEn', 'question_en', 'question.en'])) {
            $data['question_en'] = $this->input('questionEn', $this->input('question_en', $this->input('question.en')));
        }

        if ($this->hasAny(['answerAr', 'answer_ar', 'answer.ar'])) {
            $data['answer_ar'] = $this->input('answerAr', $this->input('answer_ar', $this->input('answer.ar')));
        } elseif ($this->has('answer') && is_string($this->input('answer'))) {
            $data['answer_ar'] = $this->input('answer');
        }

        if ($this->hasAny(['answerEn', 'answer_en', 'answer.en'])) {
            $data['answer_en'] = $this->input('answerEn', $this->input('answer_en', $this->input('answer.en')));
        }

        if ($this->hasAny(['status', 'isActive', 'is_active'])) {
            $status = $this->input('status');
            if ($status === null) {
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
            $data['status'] = $status;
        }

        if ($this->hasAny(['sortOrder', 'sort_order', 'order'])) {
            $data['sort_order'] = (int) $this->input('sortOrder', $this->input('sort_order', $this->input('order')));
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'faq_category_id' => ['sometimes', 'required', 'exists:faq_categories,id'],
            'question_ar' => ['sometimes', 'required', 'string', 'max:255'],
            'question_en' => ['nullable', 'string', 'max:255'],
            'answer_ar' => ['sometimes', 'required', 'string'],
            'answer_en' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::enum(FaqStatus::class)],
            'sort_order' => ['sometimes', 'integer', 'min:1'],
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
