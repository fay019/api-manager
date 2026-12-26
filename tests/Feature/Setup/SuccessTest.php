<?php

namespace Tests\Feature\Setup;

use App\Services\Installation\InstallationLock;
use Tests\SetupTestCase;

class SuccessTest extends SetupTestCase
{
    public function test_can_access_success_page(): void
    {
        $response = $this->get('/setup/success');

        $response->assertOk();
        $response->assertViewIs('setup.steps.success');
        $this->assertSame(7, $response->viewData('currentStep'));
        $this->assertSame(7, $response->viewData('totalSteps'));
    }

    public function test_install_requires_post_method(): void
    {
        $this->get('/setup/install')->assertStatus(405);
    }

    public function test_install_without_configuration_reports_an_error_without_writing_the_lock(): void
    {
        $response = $this->postSetup('/setup/install');

        $response->assertRedirect();
        $this->assertArrayHasKey('error', $this->setupData()['errors'] ?? []);
        $this->assertFalse(app(InstallationLock::class)->exists());
    }

    public function test_install_with_incomplete_configuration_does_not_create_the_lock(): void
    {
        $this->seedSetupData([
            'setup.app_name' => 'Test App',
            'setup.app_url' => 'https://test.example',
            'setup.app_env' => 'local',
        ]);

        $response = $this->postSetup('/setup/install');

        $response->assertRedirect();
        $this->assertArrayHasKey('error', $this->setupData()['errors'] ?? []);
        $this->assertFalse(app(InstallationLock::class)->exists());
    }
}
