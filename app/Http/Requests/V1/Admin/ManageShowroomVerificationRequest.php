<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\VerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageShowroomVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'month' => ['required', 'integer', 'min:1', 'max:120'],
            'monthlyPrice' => ['required', 'numeric', 'min:0'],
            'totalAmount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'integer', Rule::enum(VerificationStatus::class)],
            'startAt' => ['nullable', 'date'],
            'endAt' => ['nullable', 'date', 'after:startAt'],
            'rejectReason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
