<?php

namespace App\Http\Requests\V1\Client;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class StoreShowroomReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rating' => __('client/showroom.attributes.rating'),
            'comment' => __('client/showroom.attributes.comment'),
        ];
    }
}
