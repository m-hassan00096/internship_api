<?php

namespace App\Http\Requests\V1\Client;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\User;
use App\Services\V1\Client\ClientComparisonService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CompareRoomsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Resolve the currently authenticated active client across web and Sanctum guards.
     */
    public function authenticatedClient(): ?User
    {
        $user = Auth::guard('web')->user() ?? Auth::guard('sanctum')->user();

        if ($user instanceof User && $user->role === UserScope::CLIENT && $user->user_active === UserActive::ACTIVE) {
            return $user;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'roomIds' => [
                Rule::requiredIf(fn (): bool => $this->authenticatedClient() === null),
                'nullable',
                'array',
                'min:2',
                'max:'.ClientComparisonService::MAX_ROOMS,
            ],
            'roomIds.*' => ['required', 'integer', 'distinct', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'roomIds' => __('client/home.attributes.roomIds'),
        ];
    }
}
