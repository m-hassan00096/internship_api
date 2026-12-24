<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('manage settings');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pushEnabled' => ['sometimes', 'boolean'],
            'emailEnabled' => ['sometimes', 'boolean'],
            'smsEnabled' => ['sometimes', 'boolean'],
            'recipients' => ['sometimes', 'required', 'string', 'max:255'],
            'recipientSubtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'isActive' => ['sometimes', 'boolean'],
        ];
    }
}
