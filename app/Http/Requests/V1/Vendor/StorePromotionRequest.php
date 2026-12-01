<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'promotableType' => $this->input('promotableType', 'room'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'promotableType' => ['required', 'string', Rule::in(['room', 'package'])],
            'promotableId' => ['required', 'integer'],
            'promotionTypeId' => [
                'required',
                'integer',
                Rule::exists('promotion_types', 'id')->where('is_active', true),
            ],
            'days' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'promotableType' => __('vendor/promotion.attributes.promotable_type'),
            'promotableId' => __('vendor/promotion.attributes.promotable_id'),
            'promotionTypeId' => __('vendor/promotion.attributes.promotion_type_id'),
            'days' => __('vendor/promotion.attributes.days'),
        ];
    }
}
