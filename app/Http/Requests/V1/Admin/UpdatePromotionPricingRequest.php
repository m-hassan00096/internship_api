<?php

namespace App\Http\Requests\V1\Admin;

use App\Models\PromotionType;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePromotionPricingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $prices = $this->input('prices');

        // Allow map of placement prices, e.g.: { roomPrice: 200, packagePrice: 250, bannerPrice: 500 }
        if (empty($prices)) {
            $mapped = [];
            $allTypes = PromotionType::all()->keyBy('placement');

            $placementMappings = [
                'roomPrice' => ['room', 'home'],
                'packagePrice' => ['package'],
                'bannerPrice' => ['banner'],
            ];

            foreach ($placementMappings as $key => $placements) {
                if ($this->has($key)) {
                    foreach ($placements as $pl) {
                        if (isset($allTypes[$pl])) {
                            $mapped[] = [
                                'id' => $allTypes[$pl]->id,
                                'dailyPrice' => (float) $this->input($key),
                            ];
                        }
                    }
                }
            }

            if (! empty($mapped)) {
                $prices = $mapped;
            }
        }

        // Normalize string currency values on prices.*.dailyPrice
        if (is_array($prices)) {
            foreach ($prices as $i => $item) {
                if (is_array($item) && isset($item['dailyPrice'])) {
                    $raw = $item['dailyPrice'];
                    $clean = is_string($raw) ? preg_replace('/[^0-9.]/', '', $raw) : $raw;
                    $prices[$i]['dailyPrice'] = (float) $clean;
                }
            }
        }

        $this->merge([
            'prices' => $prices,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'prices' => ['required', 'array', 'min:1'],
            'prices.*.id' => ['required', 'integer', 'exists:promotion_types,id'],
            'prices.*.dailyPrice' => ['required', 'numeric', 'min:0', 'max:99999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'prices' => __('admin/promotion.attributes.prices'),
            'prices.*.dailyPrice' => __('admin/promotion.attributes.daily_price'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prices.required' => __('admin/promotion.errors.prices_required'),
            'prices.array' => __('admin/promotion.errors.prices_array'),
            'prices.*.dailyPrice.required' => __('admin/promotion.errors.price_invalid'),
            'prices.*.dailyPrice.numeric' => __('admin/promotion.errors.price_invalid'),
            'prices.*.dailyPrice.min' => __('admin/promotion.errors.price_invalid'),
        ];
    }
}
