<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class InstalledModeTest extends TestCase
{
    public function test_setup_routes_are_not_registered_after_installation(): void
    {
        $this->get('/setup/welcome')->assertNotFound();
    }

    public function test_home_page_is_available_in_installed_mode(): void
    {
        $this->get('/')->assertOk();
    }
}
