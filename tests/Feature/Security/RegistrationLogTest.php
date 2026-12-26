<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class RegistrationLogTest extends TestCase
{
    public function test_registration_does_not_log_passwords_or_the_raw_request(): void
    {
        Log::spy();

        $password = 'AuditRegistrationPass123!';

        $response = $this->post('/client/register', [
            'type' => 'person',
            'first_name' => 'Audit',
            'last_name' => 'User',
            'email' => 'audit-registration@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('client.login'));
        $this->assertDatabaseHas('clients', ['email' => 'audit-registration@example.com']);

        Log::shouldNotHaveReceived('info', ['Entering register method', Mockery::any()]);
        Log::shouldNotHaveReceived('info', [
            Mockery::any(),
            Mockery::on(fn ($context): bool => is_array($context) && str_contains(json_encode($context), $password)),
        ]);
    }
}
