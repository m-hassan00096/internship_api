<?php

namespace App\Http\Requests\V1\Client;

use Illuminate\Foundation\Http\FormRequest;

class ClientPackageIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['showroomIds', 'categoryIds'] as $field) {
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
            'budgetRange' => ['nullable', 'string', 'in:all,under_100k,100k_150k,150k_200k,200k_300k,over_300k'],
            'budgetMin' => ['nullable', 'numeric', 'min:0'],
            'budgetMax' => ['nullable', 'numeric', 'min:0'],
            'showroomIds' => ['nullable', 'array'],
            'showroomIds.*' => ['integer', 'min:1'],
            'categoryIds' => ['nullable', 'array'],
            'categoryIds.*' => ['integer', 'min:1'],
            'roomsCount' => ['nullable', 'string', 'in:all,3,4,5,6+'],
            'material' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', 'in:most_savings,recommended,price_asc,price_desc,latest'],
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
            'budgetRange' => __('client/package.attributes.budget_range'),
            'budgetMin' => __('client/package.attributes.budget_min'),
            'budgetMax' => __('client/package.attributes.budget_max'),
            'showroomIds' => __('client/package.attributes.showroom_ids'),
            'categoryIds' => __('client/package.attributes.category_ids'),
            'roomsCount' => __('client/package.attributes.rooms_count'),
            'material' => __('client/package.attributes.material'),
            'sort' => __('client/package.attributes.sort'),
            'perPage' => __('client/package.attributes.per_page'),
            'page' => __('client/package.attributes.page'),
        ];
    }
}
