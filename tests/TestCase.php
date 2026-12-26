<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Whether the test application starts in the installed state.
     * Setup-wizard tests override this property.
     */
    protected bool $appInstalled = true;

    protected function setUp(): void
    {
        $testingRoot = dirname(__DIR__).'/storage/framework/testing';
        $setupPath = $testingRoot.'/setup';
        $lockPath = $testingRoot.'/installed.lock';
        $envPath = $testingRoot.'/.env';
        $backupPath = $testingRoot.'/backups';

        $this->ensureDirectory($testingRoot);
        $this->ensureDirectory($setupPath);
        $this->ensureDirectory($backupPath);
        copy(dirname(__DIR__).'/.env.example', $envPath);

        foreach (glob($backupPath.'/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        foreach (glob($setupPath.'/*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        if ($this->appInstalled) {
            file_put_contents($lockPath, json_encode([
                'installed_at' => date(DATE_ATOM),
                'version' => 'test',
            ]));
        } else {
            @unlink($lockPath);
        }

        parent::setUp();

        $this->withoutVite();
    }

    private function ensureDirectory(string $path): void
    {
        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }
    }
}
