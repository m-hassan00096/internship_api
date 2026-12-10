<?php

namespace App\Http\Requests\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

class ClientFaqIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'categorySlug' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'search' => __('client/cms.attributes.search'),
            'categoryId' => __('client/cms.attributes.category_id'),
            'categorySlug' => __('client/cms.attributes.category_slug'),
        ];
    }
}
