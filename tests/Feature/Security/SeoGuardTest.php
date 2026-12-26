<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class SeoGuardTest extends TestCase
{
    public function test_unknown_paths_do_not_create_seo_records(): void
    {
        $path = 'audit-unknown-page-'.uniqid();

        $this->get('/'.$path)->assertNotFound();

        $this->assertDatabaseMissing('seo_meta', ['url' => $path]);
    }

    public function test_known_public_routes_can_still_auto_generate_seo_metadata(): void
    {
        $this->get('/')->assertOk();

        $this->assertDatabaseHas('seo_meta', ['url' => '/']);
    }

    public function test_tokenized_public_routes_do_not_create_seo_records(): void
    {
        $path = 'client/password/reset/audit-token';

        $this->get('/'.$path)->assertOk();

        $this->assertDatabaseMissing('seo_meta', ['url' => $path]);
    }
}
