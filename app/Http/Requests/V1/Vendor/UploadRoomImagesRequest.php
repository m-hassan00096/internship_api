<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class UploadRoomImagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    protected function prepareForValidation(): void
    {
        $images = $this->file('images') ?? $this->input('images');
        if ($images && ! is_array($images)) {
            $this->files->set('images', [$images]);
            $this->merge(['images' => [$images]]);
        }

        $isPrimary = $this->input('isPrimary');
        if (! is_null($isPrimary)) {
            $casted = filter_var($isPrimary, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $this->merge([
                'isPrimary' => ! is_null($casted) ? $casted : $isPrimary,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required'],
            'isPrimary' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'images' => __('vendor/room.attributes.images'),
            'images.*' => __('vendor/room.attributes.image_single'),
            'isPrimary' => __('vendor/room.attributes.is_primary'),
        ];
    }
}
