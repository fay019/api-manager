<?php

namespace Tests\Feature\Security;

use App\Models\ApiRequestLog;
use App\Models\Client;
use App\Notifications\ClientActivation;
use App\Notifications\ClientPasswordReset;
use App\Support\ApplicationUrl;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProxyAndMailUrlTest extends TestCase
{
    public function test_forwarded_for_is_not_trusted_without_an_explicit_proxy(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeader('X-Forwarded-For', '198.51.100.9')
            ->getJson('/api/v1/health')
            ->assertOk();

        $log = ApiRequestLog::query()->firstOrFail();

        $this->assertSame('203.0.113.10', $log->ip);
    }

    public function test_application_urls_use_the_configured_application_url(): void
    {
        config(['app.url' => 'https://api.example.test']);
        $this->app->instance('request', Request::create('https://evil.example/client/password/forgot'));

        $url = ApplicationUrl::route('client.password.reset', ['token' => 'probe-token']);

        $this->assertStringStartsWith('https://api.example.test/client/password/reset', $url);
    }

    public function test_password_reset_and_activation_links_ignore_a_poisoned_request_host(): void
    {
        config(['app.url' => 'https://api.example.test']);
        $this->app->instance('request', Request::create('https://evil.example/client/password/forgot'));

        $client = Client::factory()->make(['email' => 'victim@example.com']);
        $resetUrl = (new ClientPasswordReset('reset-token'))->toMail($client)->viewData['resetUrl'];
        $activationUrl = (new ClientActivation('activation-token'))->toMail($client)->viewData['activationUrl'];

        $this->assertStringStartsWith('https://api.example.test/', $resetUrl);
        $this->assertStringStartsWith('https://api.example.test/', $activationUrl);
        $this->assertStringNotContainsString('evil.example', $resetUrl);
        $this->assertStringNotContainsString('evil.example', $activationUrl);
    }
}
