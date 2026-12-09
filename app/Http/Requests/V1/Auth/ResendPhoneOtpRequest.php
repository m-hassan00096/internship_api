<?php

namespace App\Http\Requests\V1\Auth;

use App\Services\V1\Auth\ClientRegistrationService;
use Illuminate\Foundation\Http\FormRequest;

class ResendPhoneOtpRequest extends FormRequest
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^\+?[0-9]{8,20}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'phone' => __('auth.registration.attributes.phone'),
        ];
    }
}
