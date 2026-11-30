<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\DiscountType;
use App\Enums\RoomAvailabilityStatus;
use App\Enums\RoomStatus;
use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateRoomRequest extends FormRequest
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
            'categoryId' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'tagIds' => ['nullable', 'array'],
            'tagIds.*' => ['integer', 'exists:tags,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'warranty' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'discountType' => ['nullable', new Enum(DiscountType::class)],
            'discountValue' => ['nullable', 'numeric', 'min:0'],
            'availabilityStatus' => ['sometimes', 'required', new Enum(RoomAvailabilityStatus::class)],
            'preparationDays' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'required', new Enum(RoomStatus::class)],
            'currentStep' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'categoryId' => __('vendor/room.attributes.category_id'),
            'name' => __('vendor/room.attributes.name'),
            'sku' => __('vendor/room.attributes.sku'),
            'warranty' => __('vendor/room.attributes.warranty'),
            'description' => __('vendor/room.attributes.description'),
            'price' => __('vendor/room.attributes.price'),
            'discountType' => __('vendor/room.attributes.discount_type'),
            'discountValue' => __('vendor/room.attributes.discount_value'),
            'availabilityStatus' => __('vendor/room.attributes.availability_status'),
            'preparationDays' => __('vendor/room.attributes.preparation_days'),
            'status' => __('vendor/room.attributes.status'),
            'currentStep' => __('vendor/room.attributes.current_step'),
        ];
    }
}
