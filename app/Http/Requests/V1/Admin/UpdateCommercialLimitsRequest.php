<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCommercialLimitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('manage showroom contracts');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'maxRooms' => ['required', 'integer', 'min:0', 'max:10000'],
            'maxPackages' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
