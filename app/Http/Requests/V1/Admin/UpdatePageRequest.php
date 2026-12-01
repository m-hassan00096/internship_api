<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\PageStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->hasAny(['status', 'isActive'])) {
            $status = $this->input('status');
            if ($status === null) {
                $status = filter_var($this->input('isActive'), FILTER_VALIDATE_BOOLEAN)
                    ? PageStatus::ACTIVE->value
                    : PageStatus::INACTIVE->value;
            } elseif (is_string($status)) {
                $upper = strtoupper(trim($status));
                if ($upper === 'ACTIVE') {
                    $status = PageStatus::ACTIVE->value;
                } elseif ($upper === 'INACTIVE') {
                    $status = PageStatus::INACTIVE->value;
                } elseif (is_numeric($status)) {
                    $status = (int) $status;
                }
            } elseif (is_bool($status)) {
                $status = $status ? PageStatus::ACTIVE->value : PageStatus::INACTIVE->value;
            }

            $this->merge(['status' => $status]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'titleAr' => ['sometimes', 'required', 'string', 'max:255'],
            'titleEn' => ['nullable', 'string', 'max:255'],
            'documentCode' => ['nullable', 'string', 'max:50'],
            'lastUpdatedDate' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', Rule::enum(PageStatus::class)],
            'sections' => ['sometimes', 'array'],
        ];
    }

    public function attributes(): array
    {
        return [
            'titleAr' => __('admin/cms.pages.attributes.title_ar'),
            'titleEn' => __('admin/cms.pages.attributes.title_en'),
            'documentCode' => __('admin/cms.pages.attributes.document_code'),
            'lastUpdatedDate' => __('admin/cms.pages.attributes.last_updated_date'),
            'status' => __('admin/cms.pages.attributes.status'),
            'sections' => __('admin/cms.pages.attributes.sections'),
        ];
    }
}
