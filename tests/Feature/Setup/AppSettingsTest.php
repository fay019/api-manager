<?php

namespace Tests\Feature\Setup;

use Tests\SetupTestCase;

class AppSettingsTest extends SetupTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_replace([
            'app_name' => 'Test App',
            'app_url' => 'https://test.example',
            'app_env' => 'local',
            'app_debug' => '1',
            'timezone' => 'UTC',
            'locale' => 'en',
        ], $overrides);
    }

    public function test_can_access_app_settings_page(): void
    {
        $response = $this->get('/setup/app-settings');

        $response->assertOk();
        $response->assertViewIs('setup.steps.app-settings');
        $response->assertViewHas('formData');
    }

    public function test_can_store_valid_app_settings(): void
    {
        $response = $this->postSetup('/setup/app-settings', $this->validData());

        $response->assertRedirect(route('setup.database', ['setup_token' => $this->setupToken]));

        $data = $this->setupData();
        $this->assertSame('Test App', $data['setup.app_name']);
        $this->assertSame('https://test.example', $data['setup.app_url']);
        $this->assertSame('local', $data['setup.app_env']);
        $this->assertSame('UTC', $data['setup.timezone']);
        $this->assertSame('en', $data['setup.locale']);
    }

    public function test_validation_rejects_invalid_required_values(): void
    {
        $cases = [
            'app_name' => ['app_name' => ''],
            'app_url' => ['app_url' => 'not-a-valid-url'],
            'app_env' => ['app_env' => ''],
            'timezone' => ['timezone' => 'Invalid/Timezone'],
            'locale' => ['locale' => ''],
        ];

        foreach ($cases as $field => $override) {
            $response = $this->postSetup('/setup/app-settings', $this->validData($override));

            $response->assertRedirect();
            $errors = $this->setupData()['errors'] ?? [];
            $this->assertArrayHasKey($field, $errors, "Expected validation error for {$field}.");
        }
    }

    public function test_debug_is_rejected_in_production(): void
    {
        $response = $this->postSetup('/setup/app-settings', $this->validData([
            'app_env' => 'production',
            'app_debug' => '1',
        ]));

        $response->assertRedirect();
        $this->assertArrayHasKey('app_debug', $this->setupData()['errors'] ?? []);
    }

    public function test_production_environment_without_debug_is_accepted(): void
    {
        $response = $this->postSetup('/setup/app-settings', $this->validData([
            'app_env' => 'production',
            'app_debug' => '0',
        ]));

        $response->assertRedirect(route('setup.database', ['setup_token' => $this->setupToken]));
        $this->assertSame('production', $this->setupData()['setup.app_env']);
    }

    public function test_auto_detection_populates_form_data(): void
    {
        $response = $this->get('/setup/app-settings');

        $formData = $response->viewData('formData');

        $this->assertArrayHasKey('app_name', $formData);
        $this->assertArrayHasKey('app_url', $formData);
        $this->assertArrayHasKey('app_env', $formData);
        $this->assertNotEmpty($formData['app_name']);
    }

    public function test_app_settings_persist_in_setup_session(): void
    {
        $this->postSetup('/setup/app-settings', $this->validData(['app_name' => 'Persistent App']));
        $response = $this->get('/setup/app-settings');

        $formData = $response->viewData('formData');
        $this->assertSame('Persistent App', $formData['app_name']);
        $this->assertSame('https://test.example', $formData['app_url']);
    }
}
