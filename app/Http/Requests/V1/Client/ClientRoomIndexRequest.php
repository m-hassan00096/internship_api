<?php

namespace App\Http\Requests\V1\Client;

use App\Enums\RoomAvailabilityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRoomIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['showroomIds', 'tagIds'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && trim($value) !== '') {
                $this->merge([
                    $field => array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $v): bool => $v !== '')),
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'categoryId' => ['nullable', 'integer', 'min:1'],
            'priceRange' => ['nullable', 'string', 'in:all,under_50k,50k_100k,100k_150k,over_150k'],
            'priceMin' => ['nullable', 'numeric', 'min:0'],
            'priceMax' => ['nullable', 'numeric', 'min:0'],
            'city' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'showroomIds' => ['nullable', 'array'],
            'showroomIds.*' => ['integer', 'min:1'],
            'tagIds' => ['nullable', 'array'],
            'tagIds.*' => ['integer', 'min:1'],
            'material' => ['nullable', 'string', 'max:100'],
            'availabilityStatus' => ['nullable', 'integer', Rule::enum(RoomAvailabilityStatus::class)],
            'sort' => ['nullable', 'string', 'in:recommended,price_asc,price_desc,rating_desc,latest'],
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
            'search' => __('client/room.attributes.search'),
            'categoryId' => __('client/room.attributes.category_id'),
            'priceRange' => __('client/room.attributes.price_range'),
            'priceMin' => __('client/room.attributes.price_min'),
            'priceMax' => __('client/room.attributes.price_max'),
            'city' => __('client/room.attributes.city'),
            'area' => __('client/room.attributes.area'),
            'showroomIds' => __('client/room.attributes.showroom_ids'),
            'tagIds' => __('client/room.attributes.tag_ids'),
            'material' => __('client/room.attributes.material'),
            'availabilityStatus' => __('client/room.attributes.availability_status'),
            'sort' => __('client/room.attributes.sort'),
            'perPage' => __('client/room.attributes.per_page'),
            'page' => __('client/room.attributes.page'),
        ];
    }
}
