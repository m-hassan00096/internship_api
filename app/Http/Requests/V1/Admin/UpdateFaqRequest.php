<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\FaqStatus;
use App\Models\FaqCategory;
use Illuminate\Foundation\Http\FormRequest;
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

        if ($this->has('categoryId')) {
            $catVal = $this->input('categoryId');
            if ($catVal && ! is_numeric($catVal)) {
                $cat = FaqCategory::where('slug', $catVal)->first();
                $catVal = $cat?->id ?? $catVal;
            }
            $data['categoryId'] = $catVal;
        }

        if ($this->hasAny(['status', 'isActive'])) {
            $status = $this->input('status');
            if ($status === null) {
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
            $data['status'] = $status;
        }

        if ($this->has('sortOrder')) {
            $data['sortOrder'] = (int) $this->input('sortOrder');
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categoryId' => ['sometimes', 'required', 'exists:faq_categories,id'],
            'questionAr' => ['sometimes', 'required', 'string', 'max:255'],
            'questionEn' => ['nullable', 'string', 'max:255'],
            'answerAr' => ['sometimes', 'required', 'string'],
            'answerEn' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::enum(FaqStatus::class)],
            'sortOrder' => ['sometimes', 'integer', 'min:1'],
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
