<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use App\Services\V1\Vendor\VendorRolePermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorRoleRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['sometimes', 'required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(VendorRolePermissionService::allModulePermissionKeys())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('vendor/team.attributes.role_name'),
            'description' => __('vendor/team.attributes.description'),
            'permissions' => __('vendor/team.attributes.permissions'),
        ];
    }
}
