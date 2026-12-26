<?php

namespace Tests\Feature\Setup;

use Tests\SetupTestCase;

class MailConfigTest extends SetupTestCase
{
    public function test_can_access_mail_page(): void
    {
        $response = $this->get('/setup/mail');

        $response->assertOk();
        $response->assertViewIs('setup.steps.mail');
        $this->assertSame(['smtp', 'sendmail', 'log', 'mailgun'], array_keys($response->viewData('drivers')));
    }

    public function test_can_store_log_mail_config(): void
    {
        $response = $this->postSetup('/setup/mail', [
            'mail_driver' => 'log',
            'mail_from_address' => 'noreply@example.com',
            'mail_from_name' => 'API Manager',
        ]);

        $response->assertRedirect(route('setup.admin', ['setup_token' => $this->setupToken]));
        $this->assertSame('log', $this->setupData()['setup.mail_driver']);
    }

    public function test_smtp_password_is_encrypted_at_rest_and_can_be_read_back(): void
    {
        $password = 'VeryStrongSmtpPassword1!';

        $response = $this->postSetup('/setup/mail', [
            'mail_driver' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => '587',
            'mail_username' => 'user@example.com',
            'mail_password' => $password,
            'mail_encryption' => 'tls',
            'mail_from_address' => 'noreply@example.com',
            'mail_from_name' => 'API Manager',
        ]);

        $response->assertRedirect(route('setup.admin', ['setup_token' => $this->setupToken]));
        $this->assertStringNotContainsString($password, (string) file_get_contents($this->setupFilePath()));
        $this->assertNotSame($password, $this->setupData()['setup.mail_password']);

        $formData = $this->get('/setup/mail')->assertOk()->viewData('formData');
        $this->assertSame($password, $formData['mail_password']);
    }

    public function test_mail_validation_requires_driver_and_sender(): void
    {
        $cases = [
            'mail_driver' => ['mail_driver' => '', 'mail_from_address' => 'test@example.com', 'mail_from_name' => 'Test'],
            'mail_from_address' => ['mail_driver' => 'log', 'mail_from_address' => '', 'mail_from_name' => 'Test'],
        ];

        foreach ($cases as $field => $data) {
            $response = $this->postSetup('/setup/mail', $data);
            $response->assertRedirect();
            $this->assertArrayHasKey($field, $this->setupData()['errors'] ?? []);
        }
    }

    public function test_smtp_requires_host_and_port(): void
    {
        $response = $this->postSetup('/setup/mail', [
            'mail_driver' => 'smtp',
            'mail_host' => '',
            'mail_port' => '',
            'mail_from_address' => 'test@example.com',
            'mail_from_name' => 'Test',
        ]);

        $response->assertRedirect();
        $errors = $this->setupData()['errors'] ?? [];
        $this->assertArrayHasKey('mail_host', $errors);
        $this->assertArrayHasKey('mail_port', $errors);
    }
}
