<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRegistrationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('update vendor registration status');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'integer',
                Rule::in([
                    RegistrationStatus::NEW->value,
                    RegistrationStatus::UNDER_REVIEW->value,
                    RegistrationStatus::CONTACTED->value,
                    RegistrationStatus::QUALIFIED->value,
                    RegistrationStatus::AWAITING_AGREEMENT->value,
                    RegistrationStatus::CLOSED->value,
                ]),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('validation.attributes.status'),
            'notes' => __('validation.attributes.notes'),
        ];
    }
}
