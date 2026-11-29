<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\HttpStatusCode;
use App\Helpers\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateContactInfoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->hasAny(['workingHours', 'working_hours'])) {
            $data['working_hours'] = $this->input('workingHours', $this->input('working_hours'));
        }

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
            'working_hours' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => __('admin/cms.contact.attributes.phone'),
            'whatsapp' => __('admin/cms.contact.attributes.whatsapp'),
            'email' => __('admin/cms.contact.attributes.email'),
            'working_hours' => __('admin/cms.contact.attributes.working_hours'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::error(
                $validator->errors()->first(),
                HttpStatusCode::VALIDATION_ERROR
            )
        );
    }
}
