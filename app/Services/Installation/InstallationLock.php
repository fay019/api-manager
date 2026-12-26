<?php

namespace App\Services\Installation;

use RuntimeException;

class InstallationLock
{
    public function path(): string
    {
        $configuredPath = (string) config('installation.lock_file', 'storage/app/installed.lock');

        return str_starts_with($configuredPath, DIRECTORY_SEPARATOR)
            ? $configuredPath
            : base_path($configuredPath);
    }

    public function exists(): bool
    {
        return file_exists($this->path());
    }

    public function write(array $data): void
    {
        $path = $this->path();
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create installation lock directory: {$directory}");
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($json === false || file_put_contents($path, $json, LOCK_EX) === false) {
            throw new RuntimeException("Unable to write installation lock: {$path}");
        }

        @chmod($path, 0644);
    }

    public function delete(): bool
    {
        if (! $this->exists()) {
            return false;
        }

        return @unlink($this->path());
    }
}
