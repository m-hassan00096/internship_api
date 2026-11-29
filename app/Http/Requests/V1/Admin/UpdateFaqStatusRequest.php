<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\FaqStatus;
use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateFaqStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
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

            $this->merge(['status' => $status]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(FaqStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => __('admin/cms.faq.attributes.status'),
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
