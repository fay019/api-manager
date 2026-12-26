<?php

namespace Tests;

use App\Services\Installation\SetupSession;
use Illuminate\Testing\TestResponse;

abstract class SetupTestCase extends TestCase
{
    protected bool $appInstalled = false;

    protected ?string $setupToken = null;

    protected ?string $setupCsrfToken = null;

    protected function beginSetup(): void
    {
        if ($this->setupToken !== null) {
            return;
        }

        $response = $this->get('/setup/welcome');
        $response->assertOk();

        $cookie = $response->getCookie('api_manager_setup_token', false);

        $this->assertNotNull($cookie, 'The setup session cookie was not issued.');
        $this->setupToken = $cookie->getValue();

        $this->assertSame(
            1,
            preg_match('/name="_setup_token" value="([^"]+)"/', $response->getContent(), $matches),
            'The setup CSRF token was not rendered.',
        );

        $this->setupCsrfToken = html_entity_decode($matches[1], ENT_QUOTES);
        $this->withUnencryptedCookie('api_manager_setup_token', $this->setupToken);
    }

    protected function postSetup(string $uri, array $data = []): TestResponse
    {
        $this->beginSetup();
        $separator = str_contains($uri, '?') ? '&' : '?';

        return $this->post(
            $uri.$separator.http_build_query(['setup_token' => $this->setupToken]),
            array_merge(['_setup_token' => $this->setupCsrfToken], $data),
        );
    }

    protected function seedSetupData(array $data): void
    {
        $this->beginSetup();
        $payload = $this->setupData();
        file_put_contents($this->setupFilePath(), json_encode(array_replace($payload, $data)));

        // A feature-test request may retain the scoped setup session instance.
        // Keep its in-memory payload in sync after seeding a checkpoint.
        $session = app(SetupSession::class);
        if ($session->getToken() === $this->setupToken) {
            foreach ($data as $key => $value) {
                $session->set($key, $value);
            }
        }
    }

    protected function setupData(): array
    {
        $this->beginSetup();

        return json_decode((string) file_get_contents($this->setupFilePath()), true) ?: [];
    }

    protected function setupFilePath(): string
    {
        $configuredPath = (string) config('installation.wizard.session.storage_path');
        $storagePath = str_starts_with($configuredPath, DIRECTORY_SEPARATOR)
            ? $configuredPath
            : base_path($configuredPath);

        return $storagePath.'/progress_'.hash('sha256', (string) $this->setupToken).'.json';
    }
}
