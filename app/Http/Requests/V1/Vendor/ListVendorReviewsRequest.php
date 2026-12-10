<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class ListVendorReviewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'perPage' => $this->input('perPage', 5),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'replyStatus' => ['nullable', 'string', 'in:all,replied,pending,unreplied,0,1'],
            'reviewableType' => ['nullable', 'string', 'in:all,room,showroom'],
            'rating' => ['nullable', 'string', 'in:all,1,2,3,4,5'],
            'status' => ['nullable', 'string', 'in:all,0,1,2,3'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
