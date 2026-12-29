<?php

namespace App\Http\Requests\V1\Admin;

use App\Enums\ShowroomStatus;
use App\Enums\UserScope;
use App\Enums\VerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetupVendorRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->role !== UserScope::ADMIN) {
            return false;
        }

        return $user->hasRole('Super Admin')
            || $user->can('approve vendor registrations')
            || $user->can('manage vendor registrations');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:showrooms,slug'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'coverImage' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'status' => ['nullable', 'integer', Rule::enum(ShowroomStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],

            'branch' => ['nullable', 'array'],
            'branch.name' => ['required_with:branch', 'string', 'max:255'],
            'branch.city' => ['nullable', 'string', 'max:100'],
            'branch.address' => ['nullable', 'string', 'max:500'],
            'branch.phone' => ['nullable', 'string', 'max:50'],
            'branch.whatsapp' => ['nullable', 'string', 'max:50'],

            'contract' => ['required', 'array'],
            'contract.contractNumber' => ['nullable', 'string', 'max:100', 'unique:showrooms_contract,contract_number'],
            'contract.startedAt' => ['required', 'date'],
            'contract.endAt' => ['required', 'date', 'after:contract.startedAt'],
            'contract.amount' => ['required', 'numeric', 'min:0'],
            'contract.maxRooms' => ['required', 'integer', 'min:0'],
            'contract.maxPackages' => ['required', 'integer', 'min:0'],
            'contract.contractFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],

            'verification' => ['nullable', 'array'],
            'verification.month' => ['required_with:verification', 'integer', 'min:1', 'max:120'],
            'verification.monthlyPrice' => ['required_with:verification', 'numeric', 'min:0'],
            'verification.status' => ['nullable', 'integer', Rule::enum(VerificationStatus::class)],
        ];
    }
}
