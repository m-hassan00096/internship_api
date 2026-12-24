<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    protected $fillable = [
        'platform_name',
        'platform_tagline',
        'support_email',
        'support_phone',
        'default_locale',
        'default_currency',
        'default_contract_months',
        'contract_renewal_alert_days',
        'default_room_promotion_daily_price',
        'maintenance_mode',
        'maintenance_message',
        'allow_client_registration',
        'allow_vendor_registration',
        'require_admin_review_before_activation',
        'auto_approve_reviews',
        'max_comparison_rooms',
        'max_room_images',
        'otp_expiry_seconds',
        'otp_resend_cooldown_seconds',
        'enable_whatsapp_notifications',
        'enable_email_notifications',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform_name' => 'array',
            'platform_tagline' => 'array',
            'default_contract_months' => 'integer',
            'contract_renewal_alert_days' => 'integer',
            'default_room_promotion_daily_price' => 'float',
            'maintenance_mode' => 'boolean',
            'maintenance_message' => 'array',
            'allow_client_registration' => 'boolean',
            'allow_vendor_registration' => 'boolean',
            'require_admin_review_before_activation' => 'boolean',
            'auto_approve_reviews' => 'boolean',
            'max_comparison_rooms' => 'integer',
            'max_room_images' => 'integer',
            'otp_expiry_seconds' => 'integer',
            'otp_resend_cooldown_seconds' => 'integer',
            'enable_whatsapp_notifications' => 'boolean',
            'enable_email_notifications' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Singleton helper to get or initialize general platform settings.
     */
    public static function instance(): self
    {
        return static::firstOrCreate([], [
            'platform_name' => [
                'ar' => 'BaytFolio — بيت فوليو',
                'en' => 'BaytFolio Platform',
            ],
            'platform_tagline' => [
                'ar' => 'المنصة الأولى لمعارض الأثاث والغرف الجاهزة',
                'en' => 'Premier Furniture Showrooms & Ready Rooms Platform',
            ],
            'support_email' => 'support@baytfolio.com',
            'support_phone' => '+20 2 3344 5566',
            'default_locale' => 'ar',
            'default_currency' => 'EGP',
            'default_contract_months' => 12,
            'contract_renewal_alert_days' => 30,
            'default_room_promotion_daily_price' => 200.00,
            'maintenance_mode' => false,
            'maintenance_message' => [
                'ar' => 'نعمل حالياً على تحديث المنصة وسنعود قريباً.',
                'en' => 'We are currently performing scheduled maintenance and will be back shortly.',
            ],
            'allow_client_registration' => true,
            'allow_vendor_registration' => true,
            'require_admin_review_before_activation' => true,
            'auto_approve_reviews' => false,
            'max_comparison_rooms' => 4,
            'max_room_images' => 10,
            'otp_expiry_seconds' => 600,
            'otp_resend_cooldown_seconds' => 60,
            'enable_whatsapp_notifications' => true,
            'enable_email_notifications' => true,
        ]);
    }
}
