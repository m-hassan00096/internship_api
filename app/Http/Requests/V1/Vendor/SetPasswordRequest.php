<?php

namespace App\Http\Requests\V1\Vendor;

use App\Helpers\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;

class SetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', ...PasswordRules::rules(), 'confirmed:passwordConfirmation'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => __('validation.attributes.email'),
            'token' => __('validation.attributes.token'),
            'password' => __('validation.attributes.password'),
            'passwordConfirmation' => __('validation.attributes.passwordConfirmation'),
        ];
    }

    public function messages(): array
    {
        return [
            'password.confirmed' => __('vendor/registration.validation.password_confirmed'),
        ];
    }
}
