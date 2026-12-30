<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListVendorRegistrationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('view vendor registrations');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'integer', Rule::in(array_column(RegistrationStatus::cases(), 'value'))],
            'businessTypeId' => ['nullable', 'integer', 'exists:business_types,id'],
            'dateFrom' => ['nullable', 'date'],
            'dateTo' => ['nullable', 'date', 'after_or_equal:dateFrom'],
            'sortBy' => ['nullable', 'string', 'in:latest,oldest'],
            'search' => ['nullable', 'string', 'max:255'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('validation.attributes.status'),
            'search' => __('validation.attributes.search'),
            'perPage' => __('validation.attributes.perPage'),
        ];
    }
}
