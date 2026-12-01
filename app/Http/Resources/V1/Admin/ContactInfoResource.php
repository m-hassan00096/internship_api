<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\ContactInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ContactInfo
 */
class ContactInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'workingHours' => $this->working_hours,
            'preview' => [
                'clientUrl' => __('admin/cms.contact.preview.client_url'),
                'headerTitle' => __('admin/cms.contact.preview.header_title'),
                'headerSubtitle' => __('admin/cms.contact.preview.header_subtitle'),
                'copyright' => __('admin/cms.contact.preview.copyright'),
            ],
            'stats' => [
                'phoneCalls' => [
                    'count' => 142,
                    'label' => __('admin/cms.contact.stats.phone_calls.label'),
                    'trend' => __('admin/cms.contact.stats.phone_calls.trend'),
                ],
                'whatsappChats' => [
                    'count' => 48,
                    'label' => __('admin/cms.contact.stats.whatsapp_chats.label'),
                    'trend' => __('admin/cms.contact.stats.whatsapp_chats.trend'),
                ],
            ],
            'security' => [
                'bannerTitle' => __('admin/cms.contact.security.banner_title'),
                'bannerDescription' => __('admin/cms.contact.security.banner_description'),
                'lastUpdatedBy' => __('admin/cms.contact.security.admin_name'),
                'syncStatus' => __('admin/cms.contact.security.sync_status'),
                'cacheTtlSeconds' => 60,
            ],
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
