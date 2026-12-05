<?php

namespace App\Http\Resources\V1\Client;

use App\Helpers\MediaUrl;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class ClientProfileResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     name: ?string,
     *     avatar: ?string,
     *     phone: ?string,
     *     isPhoneVerified: int,
     *     email: ?string,
     *     isGoogleConnected: int,
     *     canChangePassword: int
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => $this->name,
            'avatar' => MediaUrl::from($this->avatar),
            'phone' => $this->phone,
            'isPhoneVerified' => ! empty($this->phone) ? 1 : 0,
            'email' => $this->email,
            'isGoogleConnected' => ! empty($this->google_id) ? 1 : 0,
            'canChangePassword' => $this->hasUsablePassword() ? 1 : 0,
        ];
    }
}
