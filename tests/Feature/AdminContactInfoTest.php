<?php

namespace Tests\Feature;

use App\Enums\UserScope;
use App\Models\ContactInfo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactInfoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => UserScope::ADMIN,
        ]);
    }

    public function test_admin_can_view_contact_info_with_preview_and_stats(): void
    {
        ContactInfo::create([
            'phone' => '+20 2 3344 5566',
            'whatsapp' => '+20 10 9876 5432',
            'email' => 'support@baytfolio.com',
            'working_hours' => 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)',
        ]);

        $response = $this
            ->actingAs($this->admin, 'web')
            ->getJson(route('admin.cms.contact-info.show'), ['Accept-Language' => 'ar']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone', '+20 2 3344 5566')
            ->assertJsonPath('data.whatsapp', '+20 10 9876 5432')
            ->assertJsonPath('data.email', 'support@baytfolio.com')
            ->assertJsonPath('data.workingHours', 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)')
            ->assertJsonPath('data.preview.clientUrl', 'baytfolio.com/contact')
            ->assertJsonPath('data.preview.headerTitle', 'مركز مساندة المستثمرين')
            ->assertJsonPath('data.preview.copyright', 'BaytFolio Asset Management © 2026')
            ->assertJsonPath('data.stats.phoneCalls.count', 142)
            ->assertJsonPath('data.stats.phoneCalls.trend', '+18% هذا الأسبوع')
            ->assertJsonPath('data.stats.whatsappChats.count', 48)
            ->assertJsonPath('data.stats.whatsappChats.trend', 'مستقر')
            ->assertJsonPath('data.security.lastUpdatedBy', 'عبد الرحمن الشهري (Super Admin)')
            ->assertJsonPath('data.security.cacheTtlSeconds', 60);
    }

    public function test_admin_can_update_contact_info_with_valid_data(): void
    {
        ContactInfo::create([
            'phone' => '+20 2 1111 2222',
            'whatsapp' => '+20 10 1111 2222',
            'email' => 'old@baytfolio.com',
            'working_hours' => 'قديم',
        ]);

        $payload = [
            'phone' => '+20 2 3344 5566',
            'whatsapp' => '+20 10 9876 5432',
            'email' => 'support@baytfolio.com',
            'workingHours' => 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)',
        ];

        $response = $this
            ->actingAs($this->admin, 'web')
            ->putJson(route('admin.cms.contact-info.update'), $payload, ['Accept-Language' => 'ar']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تم تحديث بيانات التواصل بنجاح ونشرها على المنصة.')
            ->assertJsonPath('data.phone', '+20 2 3344 5566')
            ->assertJsonPath('data.whatsapp', '+20 10 9876 5432')
            ->assertJsonPath('data.email', 'support@baytfolio.com');

        $this->assertDatabaseHas('contact_info', [
            'phone' => '+20 2 3344 5566',
            'whatsapp' => '+20 10 9876 5432',
            'email' => 'support@baytfolio.com',
            'working_hours' => 'من الأحد إلى الخميس - من 9:00 صباحاً حتى 6:00 مساءً (بتوقيت القاهرة)',
        ]);
    }

    public function test_unauthenticated_user_cannot_access_or_update_admin_contact_info(): void
    {
        $responseGet = $this->getJson(route('admin.cms.contact-info.show'));
        $responseGet->assertUnauthorized();

        $responsePut = $this->putJson(route('admin.cms.contact-info.update'), [
            'phone' => '+20 2 3344 5566',
            'email' => 'support@baytfolio.com',
        ]);
        $responsePut->assertUnauthorized();
    }

    public function test_validation_errors_when_updating_contact_info_with_invalid_email(): void
    {
        $response = $this
            ->actingAs($this->admin, 'web')
            ->putJson(route('admin.cms.contact-info.update'), [
                'phone' => '+20 2 3344 5566',
                'email' => 'invalid-email-format',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
