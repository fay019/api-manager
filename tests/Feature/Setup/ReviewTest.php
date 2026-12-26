<?php

namespace Tests\Feature\Setup;

use Tests\SetupTestCase;

class ReviewTest extends SetupTestCase
{
    private function completeSetupData(): array
    {
        return [
            'setup.app_name' => 'Test App',
            'setup.app_url' => 'https://test.example',
            'setup.app_env' => 'local',
            'setup.timezone' => 'UTC',
            'setup.locale' => 'en',
            'setup.database_driver' => 'sqlite',
            'setup.database_database' => 'database.sqlite',
            'setup.mail_driver' => 'log',
            'setup.mail_from_address' => 'noreply@example.com',
            'setup.mail_from_name' => 'Test App',
            'setup.admin_name' => 'Admin User',
            'setup.admin_email' => 'admin@example.com',
            'setup.admin_password' => 'not-shown-password',
        ];
    }

    public function test_review_page_is_incomplete_when_no_configuration_exists(): void
    {
        $response = $this->get('/setup/review');

        $response->assertOk();
        $response->assertViewIs('setup.steps.review');
        $response->assertViewHas('isComplete', false);
        $this->assertNotEmpty($response->viewData('warnings'));
    }

    public function test_review_page_displays_seeded_configuration_without_passwords(): void
    {
        $this->seedSetupData($this->completeSetupData());

        $response = $this->get('/setup/review');

        $response->assertOk();
        $response->assertViewHas('isComplete', true);
        $response->assertSee('Test App');
        $response->assertSee('https://test.example');
        $response->assertSee('Admin User');
        $response->assertSee('admin@example.com');
        $response->assertDontSee('not-shown-password');
        $this->assertSame('sqlite', $response->viewData('database')['driver']);
        $this->assertSame(6, $response->viewData('currentStep'));
        $this->assertSame(7, $response->viewData('totalSteps'));
    }

    public function test_review_shows_na_for_missing_fields(): void
    {
        $response = $this->get('/setup/review');

        $response->assertSee('N/A');
    }
}
