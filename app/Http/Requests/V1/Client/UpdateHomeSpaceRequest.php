<?php

namespace App\Http\Requests\V1\Client;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHomeSpaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web')?->role === UserScope::CLIENT;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'categoryId' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'roomId' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('client/my_home.attributes.space_name'),
            'categoryId' => __('client/my_home.attributes.category_id'),
            'roomId' => __('client/my_home.attributes.room_id'),
        ];
    }
}
