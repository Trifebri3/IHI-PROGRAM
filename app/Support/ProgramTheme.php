<?php

namespace App\Support;

class ProgramTheme
{
    public const DEFAULT_COLOR = '#059669';

    public const PRESETS = [
        ['name' => 'Hijau Emerald (Default / GLI)', 'hex' => '#059669'],
        ['name' => 'Merah Civic', 'hex' => '#dc2626'],
        ['name' => 'Biru Samudra', 'hex' => '#2563eb'],
        ['name' => 'Ungu Inovasi', 'hex' => '#7c3aed'],
        ['name' => 'Oranye Energi', 'hex' => '#ea580c'],
        ['name' => 'Teal Nusantara', 'hex' => '#0d9488'],
        ['name' => 'Kuning Emas', 'hex' => '#d97706'],
        ['name' => 'Pink Magenta', 'hex' => '#db2777'],
        ['name' => 'Indigo Langit', 'hex' => '#4f46e5'],
        ['name' => 'Hijau Hutan', 'hex' => '#15803d'],
    ];

    public static function sanitize(?string $hex): string
    {
        $hex = trim((string) $hex);
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
            return strtolower($hex);
        }

        return self::DEFAULT_COLOR;
    }

    public static function isDefault(?string $hex): bool
    {
        return self::sanitize($hex) === self::DEFAULT_COLOR;
    }

    /**
     * Bangun palet 11 tingkat (50..950) yang harmonis dari satu warna hex utama.
     */
    public static function palette(?string $hex): array
    {
        $base = self::sanitize($hex);
        [$r, $g, $b] = self::hexToRgb($base);

        return [
            'hex' => $base,
            'rgb' => "{$r}, {$g}, {$b}",
            'is_default' => $base === self::DEFAULT_COLOR,
            'shades' => [
                '50'  => self::mixRgb($r, $g, $b, 255, 255, 255, 0.93),
                '100' => self::mixRgb($r, $g, $b, 255, 255, 255, 0.84),
                '200' => self::mixRgb($r, $g, $b, 255, 255, 255, 0.68),
                '300' => self::mixRgb($r, $g, $b, 255, 255, 255, 0.46),
                '400' => self::mixRgb($r, $g, $b, 255, 255, 255, 0.22),
                '500' => self::mixRgb($r, $g, $b, 255, 255, 255, 0.08),
                '600' => $base,
                '700' => self::mixRgb($r, $g, $b, 15, 23, 42, 0.18),
                '800' => self::mixRgb($r, $g, $b, 15, 23, 42, 0.34),
                '900' => self::mixRgb($r, $g, $b, 15, 23, 42, 0.50),
                '950' => self::mixRgb($r, $g, $b, 9, 9, 11, 0.68),
            ],
        ];
    }

    private static function hexToRgb(string $hex): array
    {
        $clean = ltrim($hex, '#');

        return [
            hexdec(substr($clean, 0, 2)),
            hexdec(substr($clean, 2, 2)),
            hexdec(substr($clean, 4, 2)),
        ];
    }

    private static function mixRgb(int $r1, int $g1, int $b1, int $r2, int $g2, int $b2, float $weight): string
    {
        $r = (int) round($r1 * (1 - $weight) + $r2 * $weight);
        $g = (int) round($g1 * (1 - $weight) + $g2 * $weight);
        $b = (int) round($b1 * (1 - $weight) + $b2 * $weight);

        return sprintf('#%02x%02x%02x', max(0, min(255, $r)), max(0, min(255, $g)), max(0, min(255, $b)));
    }
}
