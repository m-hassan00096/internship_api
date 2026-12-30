<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\UserScope;
use Illuminate\Foundation\Http\FormRequest;

class GetDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin') || $user->can('view reports');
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
