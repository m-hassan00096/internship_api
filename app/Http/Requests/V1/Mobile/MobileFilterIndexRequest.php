<?php

namespace App\Http\Requests\V1\Mobile;

use Illuminate\Foundation\Http\FormRequest;

class MobileFilterIndexRequest extends FormRequest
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
            'type' => [
                'nullable',
                'string',
                'in:all,rooms,packages,showrooms,tags,categories,cities,areas,priceRange,availabilityStatuses',
            ],
        ];
    }
}
