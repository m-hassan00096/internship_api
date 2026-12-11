<?php

namespace App\Http\Requests\V1\Admin;

use App\Helpers\PasswordRules;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UpdateAdminStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('update users') || $user->can('manage users');
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('userActive') && $this->has('status')) {
            $this->merge(['userActive' => $this->input('status')]);
        }

        if ($this->has('role') && is_numeric($this->input('role'))) {
            $role = Role::find($this->input('role'));
            if ($role) {
                $this->merge(['role' => $role->name]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['nullable', ...PasswordRules::rules()],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($id)],
            'role' => ['sometimes', 'required', 'string', 'exists:roles,name'],
            'userActive' => ['sometimes', 'in:active,inactive,blocked,0,1,2,3'],
        ];
    }
}
