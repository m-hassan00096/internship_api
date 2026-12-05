<?php

namespace App\Http\Requests\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

class ClientSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type' => $this->input('type', 'all'),
            'perPage' => $this->input('perPage', 10),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:150'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'string', 'in:all,rooms,packages,showrooms'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'keyword' => __('client/home.attributes.keyword'),
            'categoryId' => __('client/home.attributes.categoryId'),
            'type' => __('client/home.attributes.type'),
            'perPage' => __('client/home.attributes.perPage'),
            'page' => __('client/home.attributes.page'),
        ];
    }
}
