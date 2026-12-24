<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\NotificationDelivery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NotificationDelivery
 */
class AdminNotificationDeliveryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'channel' => $this->channel,
            'eventKey' => $this->event_key,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'recipient' => $this->recipient,
            'status' => $this->status,
            'statusLabel' => $this->status_label,
            'providerResponseCode' => (int) $this->provider_response_code,
            'sentAt' => $this->sent_at?->toIso8601String(),
            'relativeTime' => $this->sent_at?->diffForHumans(),
        ];
    }
}
