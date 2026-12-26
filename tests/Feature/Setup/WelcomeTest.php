<?php

namespace Tests\Feature\Setup;

use Tests\SetupTestCase;

class WelcomeTest extends SetupTestCase
{
    public function test_can_access_welcome_page(): void
    {
        $response = $this->get('/setup/welcome');

        $response->assertOk();
        $response->assertViewIs('setup.steps.welcome');
        $response->assertViewHas('checkResults');
        $response->assertViewHas('canContinue');
        $this->assertNotNull($response->getCookie('api_manager_setup_token', false));
    }

    public function test_welcome_page_initializes_a_setup_session_with_a_csrf_secret(): void
    {
        $this->beginSetup();

        $data = $this->setupData();

        $this->assertArrayHasKey('csrf_secret', $data);
        $this->assertSame(40, strlen($data['csrf_secret']));
        $this->assertSame($data['csrf_secret'], $this->setupCsrfToken);
        $this->assertSame(1, preg_match('/^[0-9a-f-]{36}$/', (string) $this->setupToken));
    }

    public function test_welcome_page_passes_check_results_to_view(): void
    {
        $response = $this->get('/setup/welcome');

        $checkResults = $response->viewData('checkResults');

        $this->assertIsArray($checkResults);
        $this->assertArrayHasKey('passed', $checkResults);
        $this->assertArrayHasKey('errors', $checkResults);
        $this->assertArrayHasKey('warnings', $checkResults);
        $this->assertIsBool($checkResults['passed']);
    }

    public function test_requirements_can_be_rechecked_with_a_valid_csrf_token(): void
    {
        $this->beginSetup();

        $response = $this->postSetup('/setup/welcome');

        $response->assertOk();
        $response->assertViewIs('setup.steps.welcome');
        $response->assertViewHas('rechecked', true);
    }

    public function test_setup_root_redirects_to_welcome(): void
    {
        $response = $this->get('/setup');

        $response->assertStatus(301);
        $response->assertRedirect('/setup/welcome');
    }
}
