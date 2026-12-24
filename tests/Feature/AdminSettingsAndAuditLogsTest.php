<?php

namespace Tests\Feature;

use App\Enums\UserActive;
use App\Enums\UserScope;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsAndAuditLogsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        setPermissionsTeamId(1);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Test',
            'email' => 'superadmin.settings@baytfolio.com',
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);
        $this->superAdmin->assignRole('Super Admin');

        $this->moderator = User::factory()->create([
            'name' => 'Moderator Test',
            'email' => 'moderator.settings@baytfolio.com',
            'role' => UserScope::ADMIN,
            'user_active' => UserActive::ACTIVE,
        ]);
        $this->moderator->assignRole('Moderator');
    }

    public function test_unauthenticated_non_admin_and_unpermitted_admin_cannot_access_settings_or_audit_logs(): void
    {
        $this->getJson(route('admin.settings.show'))->assertUnauthorized();
        $this->putJson(route('admin.settings.update'), [])->assertUnauthorized();
        $this->getJson(route('admin.audit-logs.index'))->assertUnauthorized();
        $this->getJson(route('admin.audit-logs.export'))->assertUnauthorized();
        $this->getJson(route('admin.audit-logs.show', 1))->assertUnauthorized();

        $vendor = User::factory()->create(['role' => UserScope::VENDOR]);
        $this->actingAs($vendor, 'web')->getJson(route('admin.settings.show'))->assertForbidden();
        $this->actingAs($vendor, 'web')->getJson(route('admin.audit-logs.index'))->assertForbidden();

        // Moderator only has review permissions, not settings or audit logs (also records rejected attempts)
        $this->actingAs($this->moderator, 'web')->getJson(route('admin.settings.show'))->assertForbidden();
        $this->actingAs($this->moderator, 'web')->putJson(route('admin.settings.update'), ['maintenanceMode' => true])->assertForbidden();
        $this->actingAs($this->moderator, 'web')->getJson(route('admin.audit-logs.index'))->assertForbidden();

        $this->assertSame(3, AuditLog::where('status_code', 403)->count());
    }

    public function test_super_admin_can_view_and_update_general_settings_and_records_diff_audit_log(): void
    {
        // Initial GET creates/returns singleton settings
        $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.settings.show'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platformName.ar', 'BaytFolio — بيت فوليو')
            ->assertJsonPath('data.defaultLocale', 'ar')
            ->assertJsonPath('data.defaultCurrency', 'EGP')
            ->assertJsonPath('data.defaultContractMonths', 12)
            ->assertJsonPath('data.contractRenewalAlertDays', 30)
            ->assertJsonPath('data.defaultRoomPromotionDailyPrice', 200)
            ->assertJsonPath('data.requireAdminReviewBeforeActivation', true)
            ->assertJsonPath('data.maintenanceMode', false)
            ->assertJsonPath('data.maxComparisonRooms', 4);

        // Update settings matching frontend UI fields
        $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.settings.update'), [
                'platformName' => [
                    'ar' => 'بيتفوليو مصر',
                    'en' => 'BaytFolio Egypt',
                ],
                'supportEmail' => 'care@baytfolio.com',
                'defaultLocale' => 'en',
                'defaultCurrency' => 'SAR',
                'defaultContractMonths' => 24,
                'contractRenewalAlertDays' => 45,
                'defaultRoomPromotionDailyPrice' => 250,
                'requireAdminReviewBeforeActivation' => false,
                'maintenanceMode' => true,
                'allowClientRegistration' => false,
                'maxComparisonRooms' => 5,
                'otpExpirySeconds' => 900,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.platformName.ar', 'بيتفوليو مصر')
            ->assertJsonPath('data.platformName.en', 'BaytFolio Egypt')
            ->assertJsonPath('data.supportEmail', 'care@baytfolio.com')
            ->assertJsonPath('data.defaultLocale', 'en')
            ->assertJsonPath('data.defaultCurrency', 'SAR')
            ->assertJsonPath('data.defaultContractMonths', 24)
            ->assertJsonPath('data.contractRenewalAlertDays', 45)
            ->assertJsonPath('data.defaultRoomPromotionDailyPrice', 250)
            ->assertJsonPath('data.requireAdminReviewBeforeActivation', false)
            ->assertJsonPath('data.maintenanceMode', true)
            ->assertJsonPath('data.allowClientRegistration', false)
            ->assertJsonPath('data.maxComparisonRooms', 5)
            ->assertJsonPath('data.otpExpirySeconds', 900)
            ->assertJsonPath('data.updatedBy.id', $this->superAdmin->id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->superAdmin->id,
            'module' => 'settings',
            'action' => 'admin.settings.update',
            'is_sensitive' => true,
        ]);

        $log = AuditLog::where('module', 'settings')->latest('id')->firstOrFail();
        $this->assertSame('SAR', $log->new_values['default_currency']);
        $this->assertSame('EGP', $log->old_values['default_currency']);
        $this->assertStringStartsWith('sha256:', (string) $log->signature_hash);
    }

    public function test_admin_mutations_record_audit_logs_and_support_listing_detail_and_export(): void
    {
        // Trigger automatic audit log via Admin Staff creation (password must be redacted)
        $this->actingAs($this->superAdmin, 'web')
            ->postJson(route('admin.staff.store'), [
                'name' => '=Test Staff Audit',
                'email' => 'audit.staff@baytfolio.com',
                'password' => 'SecretPass123!',
                'passwordConfirmation' => 'SecretPass123!',
                'metadata' => [
                    'apiKey' => 'test-secret',
                    'nested' => [
                        'access_token' => 'test-token',
                        'label' => 'Retained',
                    ],
                ],
                'phone' => '01099988877',
                'role' => 'Moderator',
                'userActive' => 1,
            ])
            ->assertCreated();

        // Trigger another mutation via Contact Info update
        $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.cms.contact-info.update'), [
                'phone' => '+20 2 5555 6666',
                'email' => 'info@baytfolio.com',
            ])
            ->assertOk();

        $staffLog = AuditLog::where('module', 'staff')->firstOrFail();
        $this->assertSame('admin.staff.store', $staffLog->action);
        $this->assertTrue($staffLog->is_sensitive);
        $this->assertArrayNotHasKey('password', $staffLog->new_values ?? []);
        $this->assertArrayNotHasKey('passwordConfirmation', $staffLog->new_values ?? []);
        $this->assertSame(['nested' => ['label' => 'Retained']], $staffLog->new_values['metadata']);

        // List with KPIs, filters, and logCode search (#LOG-...)
        $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.audit-logs.index', [
                'module' => 'staff',
                'search' => '#LOG-'.$staffLog->id,
                'date' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kpis.total', 2)
            ->assertJsonPath('data.kpis.today', 2)
            ->assertJsonPath('data.kpis.sensitiveCount', 1)
            ->assertJsonPath('data.kpis.uniqueAdmins', 1)
            ->assertJsonPath('data.kpis.rejectedAttempts', 0)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $staffLog->id)
            ->assertJsonPath('data.items.0.logCode', '#LOG-'.str_pad((string) $staffLog->id, 4, '0', STR_PAD_LEFT))
            ->assertJsonPath('data.items.0.isSensitive', true)
            ->assertJsonPath('data.items.0.actor.id', $this->superAdmin->id);

        // Show single audit log detail
        $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.audit-logs.show', $staffLog->id))
            ->assertOk()
            ->assertJsonPath('data.id', $staffLog->id)
            ->assertJsonPath('data.module', 'staff')
            ->assertJsonPath('data.action', 'admin.staff.store')
            ->assertJsonStructure([
                'data' => ['id', 'logCode', 'signatureHash', 'clientPlatform', 'relativeTime', 'oldValues', 'newValues'],
            ]);

        // Export CSV with filter
        $exportResponse = $this->actingAs($this->superAdmin, 'web')
            ->get(route('admin.audit-logs.export', ['module' => 'staff']));

        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('Content-Type'));
        $csv = $exportResponse->streamedContent();
        $this->assertStringContainsString('admin.staff.store', $csv);
        $this->assertStringNotContainsString('admin.cms.contact-info.update', $csv);
    }

    public function test_audit_logs_include_action_label_note_avatar_and_login_events(): void
    {
        $this->superAdmin->update([
            'avatar' => 'avatars/superadmin.png',
            'password' => 'SecretPass123!',
        ]);

        // Admin login must record an audit log entry under module "auth"
        $this->postJson(route('login'), [
            'login' => $this->superAdmin->email,
            'password' => 'SecretPass123!',
        ])->assertOk();

        $loginLog = AuditLog::where('module', 'auth')
            ->where('action', 'admin.auth.login')
            ->firstOrFail();

        // Mutation with a justification note must persist the note
        $this->actingAs($this->superAdmin, 'web')
            ->putJson(route('admin.cms.contact-info.update'), [
                'phone' => '+20 2 5555 7777',
                'email' => 'support@baytfolio.com',
                'note' => 'تحديث رقم خدمة العملاء حسب اعتماد الإدارة.',
            ])
            ->assertOk();

        $contactLog = AuditLog::where('module', 'cms')
            ->where('action', 'admin.cms.contact-info.update')
            ->firstOrFail();

        $this->actingAs($this->superAdmin, 'web')
            ->withHeader('Accept-Language', 'ar')
            ->getJson(route('admin.audit-logs.show', $loginLog->id))
            ->assertOk()
            ->assertJsonPath('data.actionLabel', 'تسجيل دخول ناجح')
            ->assertJsonPath('data.actor.avatar', url('/storage/avatars/superadmin.png'));

        $this->actingAs($this->superAdmin, 'web')
            ->withHeader('Accept-Language', 'en')
            ->getJson(route('admin.audit-logs.show', $contactLog->id))
            ->assertOk()
            ->assertJsonPath('data.note', 'تحديث رقم خدمة العملاء حسب اعتماد الإدارة.')
            ->assertJsonPath('data.actionLabel', 'Contact Info Updated');

        $this->actingAs($this->superAdmin, 'web')
            ->getJson(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'filters' => [
                        'actionOptions' => [
                            '*' => ['key', 'label'],
                        ],
                    ],
                ],
            ]);
    }

    public function test_admin_settings_and_audit_logs_seeder_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\AdminSettingsAndAuditLogsSeeder::class);
        $firstCount = AuditLog::count();

        $this->assertGreaterThanOrEqual(7, $firstCount);

        $this->seed(\Database\Seeders\AdminSettingsAndAuditLogsSeeder::class);
        $this->assertSame($firstCount, AuditLog::count());
    }
}
