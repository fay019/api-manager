<?php

namespace App\Services;

class ServiceBadgeColorMapper
{
    private static array $colorMap = [];

    private static array $colors = [
        'info', 'success', 'warning', 'danger', 'primary',
    ];

    public static function getColor(string $name): string
    {
        if (! isset(self::$colorMap[$name])) {
            self::$colorMap[$name] = self::generateColor($name);
        }

        return self::$colorMap[$name];
    }

    private static function generateColor(string $name): string
    {
        $hash = crc32($name);
        $index = abs($hash) % count(self::$colors);

        return self::$colors[$index];
    }

    public static function getColorMap(): array
    {
        return self::$colorMap;
    }
}
