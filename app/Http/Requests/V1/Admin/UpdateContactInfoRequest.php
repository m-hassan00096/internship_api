<?php

namespace App\Http\Requests\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContactInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('phone')) {
            $data['phone'] = trim((string) $this->input('phone'));
        }

        if ($this->has('whatsapp')) {
            $data['whatsapp'] = $this->input('whatsapp') ? trim((string) $this->input('whatsapp')) : null;
        }

        if ($this->has('email')) {
            $data['email'] = trim((string) $this->input('email'));
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:50'],
            'whatsapp' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'workingHours' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => __('admin/cms.contact.attributes.phone'),
            'whatsapp' => __('admin/cms.contact.attributes.whatsapp'),
            'email' => __('admin/cms.contact.attributes.email'),
            'workingHours' => __('admin/cms.contact.attributes.working_hours'),
        ];
    }
}
