<?php

namespace App\Http\Requests\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

class ClientShowroomIndexRequest extends FormRequest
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
            'city' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'minRating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'verifiedOnly' => ['nullable', 'boolean'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'string', 'in:rating_desc,most_rooms,latest'],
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
            'search' => __('client/showroom.attributes.search'),
            'city' => __('client/showroom.attributes.city'),
            'area' => __('client/showroom.attributes.area'),
            'minRating' => __('client/showroom.attributes.min_rating'),
            'verifiedOnly' => __('client/showroom.attributes.verified_only'),
            'categoryId' => __('client/showroom.attributes.category_id'),
            'sort' => __('client/showroom.attributes.sort'),
            'perPage' => __('client/showroom.attributes.per_page'),
            'page' => __('client/showroom.attributes.page'),
        ];
    }
}
