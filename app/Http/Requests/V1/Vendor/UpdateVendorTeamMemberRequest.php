<?php

namespace App\Http\Requests\V1\Vendor;

use App\Helpers\PasswordRules;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorTeamMemberRequest extends FormRequest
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
        $memberId = (int) $this->route('member');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($memberId)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($memberId)],
            'password' => ['nullable', ...PasswordRules::rules()],
            'role' => ['sometimes', 'required', 'string', 'max:100'],
            'status' => ['sometimes', 'required', 'string', 'in:active,pending,blocked,inactive,0,1,2,3'],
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
