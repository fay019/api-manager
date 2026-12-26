<?php

namespace Tests\Feature\Setup;

use Illuminate\Support\Facades\Hash;
use Tests\SetupTestCase;

class AdminConfigTest extends SetupTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_replace([
            'admin_name' => 'John Doe',
            'admin_email' => 'admin@example.com',
            'admin_password' => 'SecurePassword123!',
            'admin_password_confirmation' => 'SecurePassword123!',
        ], $overrides);
    }

    public function test_can_access_admin_page(): void
    {
        $response = $this->get('/setup/admin');

        $response->assertOk();
        $response->assertViewIs('setup.steps.admin');
    }

    public function test_can_store_valid_admin_config_as_a_hash(): void
    {
        $response = $this->postSetup('/setup/admin', $this->validData());

        $response->assertRedirect(route('setup.review', ['setup_token' => $this->setupToken]));

        $data = $this->setupData();
        $this->assertSame('John Doe', $data['setup.admin_name']);
        $this->assertSame('admin@example.com', $data['setup.admin_email']);
        $this->assertNotSame('SecurePassword123!', $data['setup.admin_password']);
        $this->assertTrue(Hash::check('SecurePassword123!', $data['setup.admin_password']));
    }

    public function test_admin_validation_requires_valid_fields(): void
    {
        $cases = [
            'admin_name' => ['admin_name' => ''],
            'admin_email' => ['admin_email' => 'not-an-email'],
            'admin_password' => ['admin_password' => 'Aa1!short', 'admin_password_confirmation' => 'Aa1!short'],
            'admin_password' => ['admin_password_confirmation' => 'DifferentPassword123!'],
        ];

        foreach ($cases as $field => $override) {
            $response = $this->postSetup('/setup/admin', $this->validData($override));

            $response->assertRedirect();
            $this->assertArrayHasKey($field, $this->setupData()['errors'] ?? [], "Expected a validation error for {$field}.");
        }
    }

    public function test_password_policy_rejects_missing_character_classes(): void
    {
        foreach (['password123456!', 'PASSWORD123456!', 'PasswordWithoutDigit!', 'Password123456'] as $password) {
            $response = $this->postSetup('/setup/admin', $this->validData([
                'admin_password' => $password,
                'admin_password_confirmation' => $password,
            ]));

            $response->assertRedirect();
            $this->assertArrayHasKey('admin_password', $this->setupData()['errors'] ?? []);
        }
    }

    public function test_admin_config_persists_in_setup_session(): void
    {
        $this->postSetup('/setup/admin', $this->validData());

        $formData = $this->get('/setup/admin')->assertOk()->viewData('formData');
        $this->assertSame('John Doe', $formData['admin_name']);
        $this->assertSame('admin@example.com', $formData['admin_email']);
    }
}
