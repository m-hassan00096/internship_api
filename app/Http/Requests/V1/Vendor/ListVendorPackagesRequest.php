<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class ListVendorPackagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'perPage' => $this->input('perPage', 8),
            'sortBy' => $this->input('sortBy', 'latest'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'categoryId' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'in:all,draft,published,archived,0,1,2'],
            'sortBy' => ['nullable', 'string', 'in:latest,oldest,price_asc,price_desc,name_asc,name_desc'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
