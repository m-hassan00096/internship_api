<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class GetVendorAnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::VENDOR;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'period' => $this->input('period', 'this_month'),
            'startDate' => $this->input('startDate'),
            'endDate' => $this->input('endDate'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', 'in:today,last_7_days,this_month,last_3_months,this_year,custom'],
            'startDate' => ['nullable', 'required_if:period,custom', 'date'],
            'endDate' => ['nullable', 'required_if:period,custom', 'date', 'after_or_equal:startDate'],
        ];
    }
}
