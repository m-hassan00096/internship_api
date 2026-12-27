<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\NotificationTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin NotificationTemplate
 */
class AdminNotificationTemplateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => (int) $this->id,
            'key' => $this->key,
            'title' => $this->title[$locale] ?? ($this->title['ar'] ?? ''),
            'titleTranslations' => [
                'ar' => $this->title['ar'] ?? '',
                'en' => $this->title['en'] ?? '',
            ],
            'subject' => $this->subject[$locale] ?? ($this->subject['ar'] ?? ''),
            'subjectTranslations' => [
                'ar' => $this->subject['ar'] ?? '',
                'en' => $this->subject['en'] ?? '',
            ],
            'emailBody' => $this->email_body,
            'smsBody' => $this->sms_body,
            'availableVariables' => array_values($this->available_variables ?? []),
            'senderName' => $this->sender_name,
            'senderEmail' => $this->sender_email,
            'isActive' => (bool) $this->is_active,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
