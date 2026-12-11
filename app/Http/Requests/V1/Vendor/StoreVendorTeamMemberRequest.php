<?php

namespace App\Http\Requests\V1\Vendor;

use App\Helpers\PasswordRules;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class StoreVendorTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['nullable', ...PasswordRules::rules()],
            'role' => ['required', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,pending,blocked,inactive,0,1,2,3'],
            'avatar' => $this->hasFile('avatar')
                ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('vendor/team.attributes.name'),
            'email' => __('vendor/team.attributes.email'),
            'phone' => __('vendor/team.attributes.phone'),
            'password' => __('vendor/team.attributes.password'),
            'role' => __('vendor/team.attributes.role'),
            'status' => __('vendor/team.attributes.status'),
            'avatar' => __('vendor/team.attributes.avatar'),
        ];
    }
}
