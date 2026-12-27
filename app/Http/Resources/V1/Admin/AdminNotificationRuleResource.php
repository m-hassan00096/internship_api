<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\NotificationRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NotificationRule
 */
class AdminNotificationRuleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => (int) $this->id,
            'eventKey' => $this->event_key,
            'title' => $this->title[$locale] ?? ($this->title['ar'] ?? ''),
            'titleTranslations' => [
                'ar' => $this->title['ar'] ?? '',
                'en' => $this->title['en'] ?? '',
            ],
            'description' => $this->description[$locale] ?? ($this->description['ar'] ?? ''),
            'pushEnabled' => (bool) $this->push_enabled,
            'emailEnabled' => (bool) $this->email_enabled,
            'smsEnabled' => (bool) $this->sms_enabled,
            'recipients' => $this->recipients,
            'recipientSubtitle' => $this->recipient_subtitle,
            'isActive' => (bool) $this->is_active,
            'sortOrder' => (int) $this->sort_order,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
