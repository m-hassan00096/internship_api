<?php

namespace App\Http\Requests\V1\Client;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class ClientFavoriteIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === UserScope::CLIENT;
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('showroomIds');

        if (is_string($value) && trim($value) !== '') {
            $this->merge([
                'showroomIds' => array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $v): bool => $v !== '')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'showroomId' => ['nullable', 'integer', 'min:1'],
            'showroomIds' => ['nullable', 'array'],
            'showroomIds.*' => ['integer', 'min:1'],
            'sort' => ['nullable', 'string', 'in:latest,price_asc,price_desc,rating_desc'],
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
            'search' => __('client/favorites.attributes.search'),
            'categoryId' => __('client/favorites.attributes.category_id'),
            'showroomId' => __('client/favorites.attributes.showroom_id'),
            'showroomIds' => __('client/favorites.attributes.showroom_ids'),
            'sort' => __('client/favorites.attributes.sort'),
            'perPage' => __('client/favorites.attributes.per_page'),
            'page' => __('client/favorites.attributes.page'),
        ];
    }
}
