<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Spatie\Permission\Models\Role;

class ListAdminStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('view users') || $user->can('manage users');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'perPage' => $this->input('perPage', 10),
            'sortBy' => $this->input('sortBy', 'default'),
        ]);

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
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive,blocked,all,0,1,2,3'],
            'sortBy' => ['nullable', 'string', 'in:default,latest,oldest,name_asc,name_desc,last_login_desc,last_login_asc'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
