<?php

namespace App\Support;

use RuntimeException;

final class ApplicationUrl
{
    public static function route(string $name, array $parameters = []): string
    {
        return self::to(route($name, $parameters, false));
    }

    public static function to(string $path = ''): string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');

        if ($baseUrl === '') {
            throw new RuntimeException('APP_URL must be configured before generating absolute URLs.');
        }

        return $path === '' ? $baseUrl : $baseUrl.'/'.ltrim($path, '/');
    }
}
