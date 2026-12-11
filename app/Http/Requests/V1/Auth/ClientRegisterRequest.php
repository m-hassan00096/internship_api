<?php

namespace App\Http\Requests\V1\Auth;

use App\Helpers\PasswordRules;
use App\Services\V1\Auth\ClientRegistrationService;
use Illuminate\Foundation\Http\FormRequest;

class ClientRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone') && is_string($this->input('phone'))) {
            $this->merge([
                'phone' => ClientRegistrationService::normalizePhone($this->input('phone')),
            ]);
        }

        if ($this->has('name') && is_string($this->input('name'))) {
            $this->merge([
                'name' => trim($this->input('name')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^\+?[0-9]{8,20}$/'],
            'password' => ['required', ...PasswordRules::rules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('auth.registration.attributes.name'),
            'phone' => __('auth.registration.attributes.phone'),
            'password' => __('auth.registration.attributes.password'),
        ];
    }
}
