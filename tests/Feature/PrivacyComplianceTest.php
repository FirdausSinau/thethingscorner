<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AdminAuditLog;
use App\Models\PrivacyConsent;
use App\Models\PrivacyRequest;
use App\Models\Product\ProductVariant;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    private function admin(UserRole $role = UserRole::AdminMaster): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    public function test_registration_requires_privacy_and_terms_consent(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pembeli Baru',
            'email' => 'tanpa-consent@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors(['accepted_privacy', 'accepted_terms']);

        $this->assertDatabaseMissing('users', ['email' => 'tanpa-consent@example.test']);
        $this->assertDatabaseCount('privacy_consents', 0);
    }

    public function test_registration_records_consent_version_and_metadata(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pembeli Baru',
            'email' => 'consent@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'accepted_privacy' => '1',
            'accepted_terms' => '1',
        ])->assertRedirect(route('catalog.index'));

        $user = User::query()->where('email', 'consent@example.test')->firstOrFail();

        $this->assertSame(2, PrivacyConsent::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('privacy_consents', [
            'user_id' => $user->id,
            'type' => PrivacyConsent::TYPE_PRIVACY_POLICY,
            'version' => config('privacy.version'),
        ]);
        $this->assertDatabaseHas('privacy_consents', [
            'user_id' => $user->id,
            'type' => PrivacyConsent::TYPE_TERMS,
            'version' => config('privacy.version'),
        ]);
    }

    public function test_guest_checkout_requires_and_records_consent(): void
    {
        $variant = ProductVariant::query()->where('stock', '>', 3)->firstOrFail();

        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'qty' => 1]);

        $address = [
            'recipient' => 'Tamu Consent',
            'phone' => '081200000002',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'postal_code' => '40132',
            'detail' => 'Jl. Consent No. 1',
            'guest_email' => 'guest-consent@example.test',
        ];

        $this->post(route('checkout.store'), $address + ['action' => 'rates'])
            ->assertRedirect(route('checkout.index'));

        $rates = session('checkout_rates');

        $this->from(route('checkout.index'))
            ->post(route('checkout.store'), $address + [
                'action' => 'place',
                'payment_method' => 'manual_transfer',
                'shipping_option' => $rates[0]['courier'].'|'.$rates[0]['service'],
            ])
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors(['accepted_privacy', 'accepted_terms']);

        $this->assertDatabaseCount('orders', 0);

        $this->post(route('checkout.store'), $address + [
            'action' => 'place',
            'payment_method' => 'manual_transfer',
            'shipping_option' => $rates[0]['courier'].'|'.$rates[0]['service'],
            'accepted_privacy' => '1',
            'accepted_terms' => '1',
        ])->assertRedirect();

        $this->assertSame(
            2,
            PrivacyConsent::query()->where('guest_email', 'guest-consent@example.test')->count(),
        );
    }

    public function test_privacy_and_terms_pages_render_version_and_draft_notice(): void
    {
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee(config('privacy.version'))
            ->assertSee(config('privacy.dpo_email'));

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Syarat dan Ketentuan')
            ->assertSee(config('privacy.version'));
    }

    public function test_security_headers_are_sent_on_public_and_admin_pages(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertStringContainsString("frame-ancestors 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("default-src 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_admin_mutation_is_audited_and_password_is_redacted(): void
    {
        $master = $this->admin();

        $this->actingAs($master)->post(route('admin.admins.store'), [
            'name' => 'Admin Audit',
            'email' => 'audit@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.admins.index'));

        $log = AdminAuditLog::query()->where('action', 'admin.admins.store')->firstOrFail();

        $this->assertSame($master->id, $log->user_id);
        $this->assertSame('POST', $log->method);
        $this->assertSame(302, $log->status_code);
        $this->assertSame('[redacted]', $log->payload['password']);
        $this->assertSame('[redacted]', $log->payload['password_confirmation']);
        $this->assertSame('audit@example.test', $log->payload['email']);
    }

    public function test_buyer_requests_are_not_written_to_admin_audit(): void
    {
        $this->post(route('login.store'), [
            'email' => 'tidak-ada@example.test',
            'password' => 'salah',
        ]);

        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_privacy_request_can_be_submitted_and_handled_by_master(): void
    {
        $this->post(route('privacy.request.store'), [
            'email' => 'subjek@example.test',
            'type' => PrivacyRequest::TYPE_ACCESS,
            'details' => 'Minta salinan data pesanan saya.',
            'accepted' => '1',
        ])->assertRedirect();

        $privacyRequest = PrivacyRequest::query()->firstOrFail();

        $this->assertSame(PrivacyRequest::STATUS_REQUESTED, $privacyRequest->status);

        $master = $this->admin();

        $this->actingAs($master)
            ->get(route('admin.privacy-requests.index'))
            ->assertOk()
            ->assertSee('subjek@example.test')
            ->assertSee('Akses data');

        $this->actingAs($master)
            ->post(route('admin.privacy-requests.handle', $privacyRequest), [
                'status' => PrivacyRequest::STATUS_HANDLED,
                'notes' => 'Data sudah dikirim ke email.',
            ])
            ->assertRedirect();

        $privacyRequest->refresh();

        $this->assertSame(PrivacyRequest::STATUS_HANDLED, $privacyRequest->status);
        $this->assertSame($master->id, $privacyRequest->handled_by);
        $this->assertNotNull($privacyRequest->handled_at);

        $this->actingAs($this->admin(UserRole::Admin))
            ->get(route('admin.privacy-requests.index'))
            ->assertForbidden();
    }

    public function test_privacy_request_without_consent_is_rejected(): void
    {
        $this->post(route('privacy.request.store'), [
            'email' => 'subjek@example.test',
            'type' => PrivacyRequest::TYPE_DELETION,
            'details' => 'Hapus data saya.',
        ])->assertSessionHasErrors('accepted');

        $this->assertDatabaseCount('privacy_requests', 0);
    }
}
