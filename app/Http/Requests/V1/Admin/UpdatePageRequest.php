<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Enums\PageStatus;
use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->hasAny(['titleAr', 'title_ar'])) {
            $data['title_ar'] = $this->input('titleAr', $this->input('title_ar'));
        }

        if ($this->hasAny(['titleEn', 'title_en'])) {
            $data['title_en'] = $this->input('titleEn', $this->input('title_en'));
        }

        if ($this->hasAny(['documentCode', 'document_code'])) {
            $data['document_code'] = $this->input('documentCode', $this->input('document_code'));
        }

        if ($this->hasAny(['lastUpdatedDate', 'last_updated_date'])) {
            $data['last_updated_date'] = $this->input('lastUpdatedDate', $this->input('last_updated_date'));
        }

        if ($this->hasAny(['status', 'isActive', 'is_active'])) {
            $status = $this->input('status');
            if ($status === null) {
                $rawActive = $this->input('isActive', $this->input('is_active'));
                $status = filter_var($rawActive, FILTER_VALIDATE_BOOLEAN) ? PageStatus::ACTIVE->value : PageStatus::INACTIVE->value;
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
            $data['status'] = $status;
        }

        if ($this->has('sections')) {
            $data['sections'] = $this->input('sections');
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
            'title_ar' => ['sometimes', 'required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'document_code' => ['nullable', 'string', 'max:50'],
            'last_updated_date' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', Rule::enum(PageStatus::class)],
            'sections' => ['sometimes', 'array'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title_ar' => __('admin/cms.pages.attributes.title_ar'),
            'title_en' => __('admin/cms.pages.attributes.title_en'),
            'document_code' => __('admin/cms.pages.attributes.document_code'),
            'last_updated_date' => __('admin/cms.pages.attributes.last_updated_date'),
            'status' => __('admin/cms.pages.attributes.is_active'),
            'sections' => __('admin/cms.pages.attributes.sections'),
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
