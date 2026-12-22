<?php

namespace App\Http\Requests\V1\Client;

use App\Enums\UserScope;
use App\Services\V1\Client\ClientComparisonService;
use Illuminate\Foundation\Http\FormRequest;

class SyncComparisonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserScope::CLIENT;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'roomIds' => ['required', 'array', 'min:1', 'max:'.ClientComparisonService::MAX_ROOMS],
            'roomIds.*' => ['required', 'integer', 'distinct', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'roomIds' => __('client/comparisons.attributes.roomIds'),
        ];
    }
}
