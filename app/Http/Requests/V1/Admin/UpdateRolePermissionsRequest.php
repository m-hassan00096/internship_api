<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('manage users');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')->where('scope', UserScope::ADMIN->value)->where('guard_name', 'web'),
            ],
        ];
    }
}
