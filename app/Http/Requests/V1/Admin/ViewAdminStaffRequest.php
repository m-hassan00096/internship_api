<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class ViewAdminStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('view users') || $user->can('manage users');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
