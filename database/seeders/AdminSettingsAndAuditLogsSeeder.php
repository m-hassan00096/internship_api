<?php

namespace Database\Seeders;

use App\Enums\UserScope;
use App\Models\AuditLog;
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
        if ($setting->updated_by === null && $superAdmin !== null) {
            $setting->update(['updated_by' => $superAdmin->id]);
        }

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
}
