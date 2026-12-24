<?php

namespace Database\Seeders;

use App\Enums\UserScope;
use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\NotificationRule;
use App\Models\NotificationTemplate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSettingsAndAuditLogsSeeder extends Seeder
{
    /**
     * Seed default general settings and idempotent demo audit logs.
     */
    public function run(): void
    {
        $superAdmin = User::query()
            ->where('role', UserScope::ADMIN)
            ->orderBy('id')
            ->first();

        $commercialAdmin = User::query()
            ->where('email', 'commercial@baytfolio.com')
            ->first() ?? $superAdmin;

        $operationsAdmin = User::query()
            ->where('email', 'operations@baytfolio.com')
            ->first() ?? $superAdmin;

        $moderator = User::query()
            ->where('email', 'moderation@baytfolio.com')
            ->first() ?? $superAdmin;

        $setting = Setting::instance();
        $settingPatch = [];
        if ($setting->updated_by === null && $superAdmin !== null) {
            $settingPatch['updated_by'] = $superAdmin->id;
        }
        if ($setting->allowed_image_formats === null) {
            $settingPatch['allowed_image_formats'] = ['jpg', 'jpeg', 'png', 'webp'];
        }
        if ($setting->blocked_keywords === null) {
            $settingPatch['blocked_keywords'] = ['واتساب', 'تواصل خاص', 'خصم خارجي', 'whatsapp', 'http://', 'https://'];
        }
        if ($settingPatch !== []) {
            $setting->update($settingPatch);
        }

        $this->seedNotificationRules($superAdmin?->id);
        $this->seedNotificationTemplates($superAdmin?->id);
        $this->seedNotificationDeliveries();

        if (AuditLog::query()->exists()) {
            return;
        }

        $entries = [
            [
                'user_id' => $superAdmin?->id,
                'module' => 'roles',
                'action' => 'admin.roles.permissions.update',
                'description' => 'تحديث صلاحيات الدور Commercial Admin',
                'note' => 'بناءً على اعتماد الإدارة التنفيذية لتفويض صلاحيات تعاقدات معارض الربع الأول.',
                'is_sensitive' => true,
                'status_code' => 200,
                'target_ref' => 'Role: #Commercial Admin',
                'old_values' => [
                    'permissions' => ['view promotions', 'view showrooms'],
                ],
                'new_values' => [
                    'permissions' => ['view promotions', 'approve promotions', 'manage promotion pricing', 'view showrooms'],
                ],
                'ip_address' => '192.168.1.45',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                'created_at' => now()->subMinutes(6),
            ],
            [
                'user_id' => $commercialAdmin?->id,
                'module' => 'promotions',
                'action' => 'admin.promotions.update-status',
                'description' => 'اعتماد حملة ترويجية مميزة لباقة الأناقة الهندسية',
                'is_sensitive' => false,
                'status_code' => 200,
                'target_ref' => 'Promotion: #1',
                'old_values' => ['status' => 'PENDING'],
                'new_values' => ['status' => 'APPROVED'],
                'ip_address' => '84.235.91.12',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'created_at' => now()->subMinutes(28),
            ],
            [
                'user_id' => $operationsAdmin?->id,
                'module' => 'vendor_registrations',
                'action' => 'admin.vendor-registrations.approve',
                'description' => 'اعتماد طلب انضمام معرض جديد وتفعيل العقد التجاري',
                'is_sensitive' => false,
                'status_code' => 200,
                'target_ref' => 'Vendor_registrations: #1',
                'old_values' => ['status' => 'PENDING'],
                'new_values' => ['status' => 'APPROVED'],
                'ip_address' => '212.100.74.8',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                'created_at' => now()->subMinutes(49),
            ],
            [
                'user_id' => $superAdmin?->id,
                'module' => 'settings',
                'action' => 'admin.settings.update',
                'description' => 'تحديث الإعدادات العامة للمنصة وضوابط العقود',
                'is_sensitive' => true,
                'status_code' => 200,
                'auditable_type' => Setting::class,
                'auditable_id' => $setting->id,
                'target_ref' => 'Setting: #'.$setting->id,
                'old_values' => [
                    'default_contract_months' => 6,
                    'default_room_promotion_daily_price' => 150,
                ],
                'new_values' => [
                    'default_contract_months' => 12,
                    'default_room_promotion_daily_price' => 200,
                ],
                'ip_address' => '10.0.4.11',
                'user_agent' => 'PostmanRuntime/7.43.0',
                'created_at' => now()->subMinutes(90),
            ],
            [
                'user_id' => $moderator?->id,
                'module' => 'reviews',
                'action' => 'admin.reviews.update-status',
                'description' => 'اعتماد ونشر تقييم العميل لغرفة نوم ميلانو كونسيبت',
                'is_sensitive' => false,
                'status_code' => 200,
                'target_ref' => 'Reviews: #21',
                'old_values' => ['status' => 'PENDING'],
                'new_values' => ['status' => 'APPROVED'],
                'ip_address' => '89.148.24.110',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0',
                'created_at' => now()->subHours(2),
            ],
            [
                'user_id' => $moderator?->id,
                'module' => 'settings',
                'action' => 'admin.settings.update',
                'description' => 'محاولة غير مصرح بها لتعديل الإعدادات العامة',
                'is_sensitive' => true,
                'status_code' => 403,
                'target_ref' => 'Setting: #'.$setting->id,
                'old_values' => null,
                'new_values' => ['maintenanceMode' => true],
                'ip_address' => '89.148.24.110',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0',
                'created_at' => now()->subHours(3),
            ],
            [
                'user_id' => $superAdmin?->id,
                'module' => 'auth',
                'action' => 'admin.auth.login',
                'description' => 'تسجيل دخول ناجح إلى لوحة الإدارة',
                'is_sensitive' => false,
                'status_code' => 200,
                'target_ref' => 'Auth: #'.($superAdmin?->id ?? 1),
                'old_values' => null,
                'new_values' => null,
                'ip_address' => '192.168.1.45',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                'created_at' => now()->subHours(4),
            ],
        ];

        foreach ($entries as $index => $entry) {
            $timestamp = $entry['created_at']->toIso8601String();
            $entry['signature_hash'] = 'sha256:'.hash('sha256', implode('|', [
                (string) ($entry['user_id'] ?? 'system'),
                $entry['module'],
                $entry['action'],
                $timestamp,
                (string) $index,
            ]));

            $log = new AuditLog($entry);
            $log->created_at = $entry['created_at'];
            $log->updated_at = $entry['created_at'];
            $log->save();
        }
    }

    private function seedNotificationRules(?int $adminId): void
    {
        $rules = [
            [
                'event_key' => 'vendor_registration_submitted',
                'title' => [
                    'ar' => 'طلب انضمام معرض جديد',
                    'en' => 'New Showroom Registration Request',
                ],
                'description' => [
                    'ar' => 'عند إرسال طلب اعتماد تاجر جديد مع السجل التجاري',
                    'en' => 'Triggered when a vendor submits a new showroom registration with commercial record.',
                ],
                'push_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => false,
                'recipients' => 'operations@baytfolio.com',
                'recipient_subtitle' => 'مشرفو عمليات المعارض',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'event_key' => 'vendor_registration_approved',
                'title' => [
                    'ar' => 'اعتماد وتفعيل حساب المعرض (Approved)',
                    'en' => 'Showroom Account Approved & Activated',
                ],
                'description' => [
                    'ar' => 'فور تغيير الحالة إلى معتمد وإنشاء بيانات الدخول',
                    'en' => 'Triggered immediately upon approval and credentials creation.',
                ],
                'push_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => true,
                'recipients' => 'المالك المسجل للمعرض',
                'recipient_subtitle' => 'رابط تفعيل كلمة المرور عبر SMS + إيميل رسمي',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'event_key' => 'contract_expiring_soon',
                'title' => [
                    'ar' => 'اقتراب انتهاء عقد المعرض التجاري',
                    'en' => 'Showroom Commercial Contract Expiring Soon',
                ],
                'description' => [
                    'ar' => 'تنطلق التنبيهات تلقائياً قبل 30 يوماً وقبل 7 أيام',
                    'en' => 'Dispatched automatically 30 days and 7 days before expiry.',
                ],
                'push_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => false,
                'recipients' => 'مدير المعرض + فريق المبيعات',
                'recipient_subtitle' => 'لوحة تحكم المعرض & commercial@baytfolio.com',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'event_key' => 'promotion_request_submitted',
                'title' => [
                    'ar' => 'طلب ترويج جديد قيد المراجعة',
                    'en' => 'New Promotion Request Pending Review',
                ],
                'description' => [
                    'ar' => 'عند قيام مصنع برفع طلب حملة إعلانية أو تثبيت باقة',
                    'en' => 'Triggered when a showroom submits a new promotional campaign or featured package.',
                ],
                'push_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => false,
                'recipients' => 'مشرفو قسم الترويج التجاري',
                'recipient_subtitle' => 'تنبيه عاجل في لوحة التحكم الإدارية',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'event_key' => 'room_suspended_by_reports',
                'title' => [
                    'ar' => 'تعليق أو إيقاف غرفة بسبب البلاغات',
                    'en' => 'Room Suspended Due to Reports Threshold',
                ],
                'description' => [
                    'ar' => 'إجراء تنظيمي فوري عند تجاوز مؤشر الشكاوى الحد المسموح',
                    'en' => 'Immediate regulatory alert when reports exceed the allowed threshold.',
                ],
                'push_enabled' => true,
                'email_enabled' => true,
                'sms_enabled' => true,
                'recipients' => 'إدارة المعرض المخالف + الدعم الفني',
                'recipient_subtitle' => 'رسالة تنبيهية فورية مع توثيق الأسباب الرسمية',
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($rules as $rule) {
            NotificationRule::firstOrCreate(
                ['event_key' => $rule['event_key']],
                array_merge($rule, ['updated_by' => $adminId])
            );
        }
    }

    private function seedNotificationTemplates(?int $adminId): void
    {
        $templates = [
            [
                'key' => 'onboarding_success',
                'title' => [
                    'ar' => 'إشعار اعتماد تسجيل معرض جديد (Onboarding Success)',
                    'en' => 'Showroom Onboarding Success Notification',
                ],
                'subject' => [
                    'ar' => 'تم اعتماد معرضكم بنجاح في منصة BaytFolio',
                    'en' => 'Your Showroom Has Been Approved on BaytFolio',
                ],
                'email_body' => 'أهلاً بكم {showroom_name}، بنجاح التحقق من بيانات السجل التجاري واعتماد انضمامكم كمعرض معتمد في منصة BaytFolio. يمكنكم تفعيل حسابكم عبر الرابط التالي: {activation_link}',
                'sms_body' => 'تم اعتماد معرض {showroom_name} في BaytFolio. رابط التفعيل: {activation_link}',
                'available_variables' => ['{showroom_name}', '{activation_link}'],
                'sender_name' => 'BaytFolio Enterprise',
                'sender_email' => 'noreply@baytfolio.com',
                'is_active' => true,
            ],
            [
                'key' => 'vendor_registration_received',
                'title' => [
                    'ar' => 'إشعار استلام طلب انضمام معرض جديد',
                    'en' => 'New Vendor Registration Received',
                ],
                'subject' => [
                    'ar' => 'طلب انضمام جديد من معرض {showroom_name}',
                    'en' => 'New Showroom Registration: {showroom_name}',
                ],
                'email_body' => 'تم تسجيل طلب انضمام جديد للمعرض {showroom_name} برقم سجل تجاري {commercial_register}. يرجى المراجعة من لوحة الإدارة.',
                'sms_body' => 'طلب انضمام معرض جديد: {showroom_name}',
                'available_variables' => ['{showroom_name}', '{commercial_register}'],
                'sender_name' => 'BaytFolio Enterprise',
                'sender_email' => 'noreply@baytfolio.com',
                'is_active' => true,
            ],
            [
                'key' => 'contract_renewal_reminder',
                'title' => [
                    'ar' => 'تنبيه اقتراب انتهاء العقد التجاري',
                    'en' => 'Commercial Contract Renewal Reminder',
                ],
                'subject' => [
                    'ar' => 'تذكير: عقد معرض {showroom_name} ينتهي خلال {days_remaining} يوماً',
                    'en' => 'Reminder: {showroom_name} Contract Expires in {days_remaining} Days',
                ],
                'email_body' => 'نود تذكيركم بأن العقد التجاري لمعرض {showroom_name} سينتهي بتاريخ {end_date} (متبقي {days_remaining} يوماً). يرجى التواصل لتجديد الباقة.',
                'sms_body' => 'ينتهي عقد معرض {showroom_name} خلال {days_remaining} يوماً ({end_date}).',
                'available_variables' => ['{showroom_name}', '{end_date}', '{days_remaining}'],
                'sender_name' => 'BaytFolio Enterprise',
                'sender_email' => 'noreply@baytfolio.com',
                'is_active' => true,
            ],
            [
                'key' => 'promotion_pending_review',
                'title' => [
                    'ar' => 'إشعار طلب ترويج جديد قيد المراجعة',
                    'en' => 'New Promotion Pending Review',
                ],
                'subject' => [
                    'ar' => 'طلب حملة ترويجية جديد #{promotion_id} من {showroom_name}',
                    'en' => 'New Promotion Request #{promotion_id} from {showroom_name}',
                ],
                'email_body' => 'قام معرض {showroom_name} بإرسال طلب ترويج جديد برقم #{promotion_id}. يرجى المراجعة والاعتماد.',
                'sms_body' => null,
                'available_variables' => ['{showroom_name}', '{promotion_id}'],
                'sender_name' => 'BaytFolio Enterprise',
                'sender_email' => 'noreply@baytfolio.com',
                'is_active' => true,
            ],
            [
                'key' => 'room_auto_suspended',
                'title' => [
                    'ar' => 'إشعار تعليق غرفة تلقائياً بسبب البلاغات',
                    'en' => 'Room Auto-Suspended Due to Reports',
                ],
                'subject' => [
                    'ar' => 'تنبيه إداري: تم تعليق الغرفة {room_name} مؤقتاً',
                    'en' => 'Notice: Room {room_name} Temporarily Suspended',
                ],
                'email_body' => 'تم تعليق عرض الغرفة {room_name} التابعة لمعرض {showroom_name} مؤقتاً بسبب بلوغ {reports_count} بلاغات خلال الفترة المحددة للمراجعة.',
                'sms_body' => 'تم تعليق الغرفة {room_name} مؤقتاً للمراجعة بعد {reports_count} بلاغات.',
                'available_variables' => ['{showroom_name}', '{room_name}', '{reports_count}'],
                'sender_name' => 'BaytFolio Enterprise',
                'sender_email' => 'noreply@baytfolio.com',
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::firstOrCreate(
                ['key' => $template['key']],
                array_merge($template, ['updated_by' => $adminId])
            );
        }
    }

    private function seedNotificationDeliveries(): void
    {
        if (NotificationDelivery::query()->exists()) {
            return;
        }

        $deliveries = [
            [
                'channel' => 'email',
                'event_key' => 'vendor_registration_approved',
                'title' => 'تفعيل حساب معرض الرواد',
                'subtitle' => 'SES-Message-ID: 9812-adfe',
                'recipient' => 'admin@alrowad-fur.sa',
                'status' => 'delivered',
                'status_label' => 'تم التسليم 200 OK',
                'provider_response_code' => 200,
                'sent_at' => now()->subMinutes(5),
            ],
            [
                'channel' => 'sms',
                'event_key' => 'auth_otp',
                'title' => 'رمز تسجيل دخول أحادي (OTP)',
                'subtitle' => 'Route: Unifonic Direct',
                'recipient' => '+20 10 *** 4120',
                'status' => 'delivered',
                'status_label' => 'تم التسليم DLR',
                'provider_response_code' => 200,
                'sent_at' => now()->subMinutes(11),
            ],
            [
                'channel' => 'push',
                'event_key' => 'promotion_request_submitted',
                'title' => 'طلب ترويج جديد معلق #PR-881',
                'subtitle' => 'FCM Topic: commercial-ops',
                'recipient' => 'operations@baytfolio.com',
                'status' => 'delivered',
                'status_label' => 'تم التسليم 200 OK',
                'provider_response_code' => 200,
                'sent_at' => now()->subMinutes(24),
            ],
            [
                'channel' => 'email',
                'event_key' => 'contract_expiring_soon',
                'title' => 'تنبيه تجديد عقد معرض البيت الراقي',
                'subtitle' => 'SES-Message-ID: 9741-bc10',
                'recipient' => 'owner@elegant-home.com',
                'status' => 'delivered',
                'status_label' => 'تم التسليم 200 OK',
                'provider_response_code' => 200,
                'sent_at' => now()->subHours(2),
            ],
        ];

        foreach ($deliveries as $delivery) {
            NotificationDelivery::create($delivery);
        }
    }
}
