<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationTemplateRequest extends FormRequest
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
            'title' => ['sometimes', 'array'],
            'title.ar' => ['sometimes', 'required', 'string', 'max:200'],
            'title.en' => ['sometimes', 'required', 'string', 'max:200'],
            'subject' => ['sometimes', 'array'],
            'subject.ar' => ['sometimes', 'required', 'string', 'max:255'],
            'subject.en' => ['sometimes', 'required', 'string', 'max:255'],
            'emailBody' => ['sometimes', 'required', 'string', 'max:5000'],
            'smsBody' => ['sometimes', 'nullable', 'string', 'max:500'],
            'senderName' => ['sometimes', 'required', 'string', 'max:100'],
            'senderEmail' => ['sometimes', 'required', 'email', 'max:255'],
            'isActive' => ['sometimes', 'boolean'],
        ];
    }
}
