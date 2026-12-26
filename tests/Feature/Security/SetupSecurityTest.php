<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Schema;
use Tests\SetupTestCase;

class SetupSecurityTest extends SetupTestCase
{
    private function validAppSettings(): array
    {
        return [
            'app_name' => 'Test App',
            'app_url' => 'https://test.example',
            'app_env' => 'local',
            'app_debug' => '1',
            'timezone' => 'UTC',
            'locale' => 'en',
        ];
    }

    public function test_setup_post_without_csrf_token_is_rejected(): void
    {
        $this->beginSetup();

        $response = $this->post(
            '/setup/app-settings?setup_token='.$this->setupToken,
            $this->validAppSettings(),
        );

        $response->assertStatus(419);
        $this->assertArrayNotHasKey('setup.app_name', $this->setupData());
    }

    public function test_setup_post_with_wrong_csrf_token_is_rejected(): void
    {
        $this->beginSetup();

        $response = $this->post(
            '/setup/app-settings?setup_token='.$this->setupToken,
            array_merge(['_setup_token' => 'wrong-token'], $this->validAppSettings()),
        );

        $response->assertStatus(419);
        $this->assertArrayNotHasKey('setup.app_name', $this->setupData());
    }

    public function test_setup_pages_do_not_require_the_application_database_tables(): void
    {
        Schema::dropIfExists('seo_meta');

        $this->get('/setup/welcome')->assertOk();
    }
}
