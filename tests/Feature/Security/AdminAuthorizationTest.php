<?php

namespace Tests\Feature\Security;

use App\Models\Setting;
use App\Models\User;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    public function test_a_normal_user_is_denied_every_manual_admin_action(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $actions = [
            ['/admin/settings/save-contact-email', ['contact_email' => 'security@example.com']],
            ['/admin/health-check/test', []],
            ['/admin/api-request-logs/archive', []],
        ];

        foreach ($actions as [$uri, $payload]) {
            $this->actingAs($user)
                ->postJson($uri, $payload)
                ->assertForbidden();
        }
    }

    public function test_an_admin_can_update_the_contact_email(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->postJson('/admin/settings/save-contact-email', ['contact_email' => 'security@example.com'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('security@example.com', Setting::get('contact_email'));
    }

    public function test_guests_are_redirected_to_login_before_the_admin_check(): void
    {
        $this->postJson('/admin/settings/save-contact-email', ['contact_email' => 'guest@example.com'])
            ->assertUnauthorized();
    }

    public function test_public_login_is_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
