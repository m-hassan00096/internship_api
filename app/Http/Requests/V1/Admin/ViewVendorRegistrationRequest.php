<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class ViewVendorRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('view vendor registrations');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
