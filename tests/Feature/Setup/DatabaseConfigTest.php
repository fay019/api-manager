<?php

namespace Tests\Feature\Setup;

use Tests\SetupTestCase;

class DatabaseConfigTest extends SetupTestCase
{
    public function test_can_access_database_page(): void
    {
        $response = $this->get('/setup/database');

        $response->assertOk();
        $response->assertViewIs('setup.steps.database');
        $this->assertSame(['sqlite', 'mysql', 'pgsql'], array_keys($response->viewData('drivers')));
    }

    public function test_can_store_sqlite_database_config(): void
    {
        $response = $this->postSetup('/setup/database', [
            'database_driver' => 'sqlite',
            'database_database' => 'database.sqlite',
        ]);

        $response->assertRedirect(route('setup.mail', ['setup_token' => $this->setupToken]));

        $data = $this->setupData();
        $this->assertSame('sqlite', $data['setup.database_driver']);
        $this->assertSame('database.sqlite', $data['setup.database_database']);
    }

    public function test_database_driver_is_required(): void
    {
        $response = $this->postSetup('/setup/database', ['database_driver' => '']);

        $response->assertRedirect();
        $this->assertArrayHasKey('database_driver', $this->setupData()['errors'] ?? []);
    }

    public function test_mysql_requires_host_and_port(): void
    {
        $response = $this->postSetup('/setup/database', [
            'database_driver' => 'mysql',
            'database_host' => '',
            'database_port' => '',
            'database_database' => 'api_manager',
            'database_username' => 'root',
        ]);

        $response->assertRedirect();
        $errors = $this->setupData()['errors'] ?? [];
        $this->assertArrayHasKey('database_host', $errors);
        $this->assertArrayHasKey('database_port', $errors);
    }

    public function test_sqlite_connection_test_returns_json_success(): void
    {
        $response = $this->postSetup('/setup/database/test', [
            'database_driver' => 'sqlite',
            'database_database' => ':memory:',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);
    }
}
