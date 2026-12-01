<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\FaqStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaqStatusRequest extends FormRequest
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
}
