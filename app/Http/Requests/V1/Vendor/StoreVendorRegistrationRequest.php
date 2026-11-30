<?php

namespace App\Http\Requests\V1\Vendor;

use App\Enums\RegistrationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVendorRegistrationRequest extends FormRequest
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
            'vendorName' => ['required', 'string', 'max:255'],
            'businessTypeId' => [
                'required',
                'integer',
                Rule::exists('business_types', 'id')->where('is_active', true),
            ],
            'contactName' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
                Rule::unique('vendor_registrations', 'email')->where(function ($query): void {
                    $query->whereNotIn('status', [RegistrationStatus::REJECTED->value]);
                }),
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                'unique:users,phone',
                Rule::unique('vendor_registrations', 'phone')->where(function ($query): void {
                    $query->whereNotIn('status', [RegistrationStatus::REJECTED->value]);
                }),
            ],
            'hasWhatsapp' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'vendorName' => __('vendor/registration.attributes.vendorName'),
            'businessTypeId' => __('vendor/registration.attributes.businessTypeId'),
            'contactName' => __('vendor/registration.attributes.contactName'),
            'email' => __('vendor/registration.attributes.email'),
            'phone' => __('vendor/registration.attributes.phone'),
            'hasWhatsapp' => __('vendor/registration.attributes.hasWhatsapp'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'businessTypeId.exists' => __('vendor/registration.validation.business_type_invalid'),
            'email.unique' => __('vendor/registration.validation.email_unique'),
            'phone.unique' => __('vendor/registration.validation.phone_unique'),
        ];
    }
}
