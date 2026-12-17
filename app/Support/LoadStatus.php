<?php

namespace App\Support;

final class LoadStatus
{
    public const GROUPS = ['Pending', 'At pickup', 'In transit', 'Delivered', 'Needs attention'];

    public static function group(?string $status): string
    {
        $status = strtoupper(trim((string) $status));

        if (preg_match('/NOT DONE|REVIS|WAITING|ADDITIONAL|ASKED|HANDOVER|DROPPED/', $status)) {
            return 'Needs attention';
        }
        if (str_contains($status, 'DELIVERED')) {
            return 'Delivered';
        }
        if (preg_match('/PKUP|PICKUP|START/', $status)) {
            return 'At pickup';
        }
        if (preg_match('/AT DEL|ETA|WAY|DEL |LOADED/', $status)) {
            return 'In transit';
        }

        return 'Pending';
    }

    public static function css(?string $status): string
    {
        return match (self::group($status)) {
            'At pickup' => 'gk',
            'In transit' => 'gt',
            'Delivered' => 'gd',
            'Needs attention' => 'ga',
            default => 'gp',
        };
    }

    public static function driverTokens(?string $driver): array
    {
        $driver = preg_replace('/\(.*?\)/', '', (string) $driver);
        return array_values(array_filter(array_map(
            fn ($token) => strtoupper(trim($token)),
            preg_split('/\s*[+\/]\s*/', $driver) ?: [],
        )));
    }
}
