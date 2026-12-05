<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShowroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'businessTypeId' => ['sometimes', 'required', 'integer', 'exists:business_types,id'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'logo' => $this->hasFile('logo')
                ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
                : ['nullable', 'string', 'max:500'],
            'coverImage' => $this->hasFile('coverImage')
                ? ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('vendor/showroom.attributes.name'),
            'businessTypeId' => __('vendor/showroom.attributes.business_type_id'),
            'bio' => __('vendor/showroom.attributes.bio'),
            'phone' => __('vendor/showroom.attributes.phone'),
            'whatsapp' => __('vendor/showroom.attributes.whatsapp'),
            'logo' => __('vendor/showroom.attributes.logo'),
            'coverImage' => __('vendor/showroom.attributes.cover_image'),
        ];
    }
}
