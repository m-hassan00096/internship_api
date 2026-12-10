<?php

namespace App\Http\Resources\V1\Client;

use App\Models\ContactInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ContactInfo
 */
class ClientContactInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'workingHours' => $this->working_hours,
        ];
    }
}
