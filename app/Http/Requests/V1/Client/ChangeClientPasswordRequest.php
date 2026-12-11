<?php

namespace App\Http\Requests\V1\Client;

use App\Helpers\PasswordRules;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class ChangeClientPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === UserScope::CLIENT;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'currentPassword' => ['required', 'string', 'max:100'],
            'newPassword' => ['required', ...PasswordRules::rules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'currentPassword' => __('client/profile.attributes.current_password'),
            'newPassword' => __('client/profile.attributes.new_password'),
        ];
    }
}
