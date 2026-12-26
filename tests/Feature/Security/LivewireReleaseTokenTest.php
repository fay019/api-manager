<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class LivewireReleaseTokenTest extends TestCase
{
    public function test_release_token_is_stable_without_a_cached_config(): void
    {
        $firstLoad = require config_path('livewire.php');
        $secondLoad = require config_path('livewire.php');

        $this->assertIsString($firstLoad['release_token']);
        $this->assertNotSame('', $firstLoad['release_token']);
        $this->assertSame($firstLoad['release_token'], $secondLoad['release_token']);
    }
}
