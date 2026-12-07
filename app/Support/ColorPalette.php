<?php

namespace App\Support;

use Illuminate\Support\Str;

final class ColorPalette
{
    /**
     * Common e-commerce colour names mapped to hex codes.
     *
     * @var array<string, string>
     */
    private const PRESETS = [
        'Black' => '#171717',
        'White' => '#FFFFFF',
        'Navy' => '#1E3A8A',
        'Blue' => '#2563EB',
        'Sky Blue' => '#38BDF8',
        'Royal Blue' => '#1D4ED8',
        'Light Blue' => '#93C5FD',
        'Red' => '#DC2626',
        'Maroon' => '#7F1D1D',
        'Burgundy' => '#881337',
        'Crimson' => '#B91C1C',
        'Green' => '#15803D',
        'Emerald' => '#047857',
        'Dark Green' => '#14532D',
        'Olive' => '#4D7C0F',
        'Mint' => '#6EE7B7',
        'Teal' => '#0F766E',
        'Cyan' => '#0891B2',
        'Yellow' => '#EAB308',
        'Mustard' => '#CA8A04',
        'Gold' => '#D97706',
        'Orange' => '#EA580C',
        'Coral' => '#F97316',
        'Pink' => '#EC4899',
        'Rose' => '#F43F5E',
        'Rose Gold' => '#B76E79',
        'Purple' => '#7C3AED',
        'Lavender' => '#A78BFA',
        'Indigo' => '#4338CA',
        'Brown' => '#78350F',
        'Chocolate' => '#451A03',
        'Tan' => '#D2B48C',
        'Beige' => '#D6C7B2',
        'Cream' => '#FEF3C7',
        'Off White' => '#F8FAFC',
        'Khaki' => '#A3A380',
        'Gray' => '#6B7280',
        'Grey' => '#6B7280',
        'Silver' => '#CBD5E1',
        'Slate' => '#475569',
        'Charcoal' => '#374151',
        'Graphite' => '#1F2937',
    ];

    /**
     * Curated swatches shown in the admin variant colour picker.
     *
     * @return array<int, array{name: string, hex: string}>
     */
    public static function presets(): array
    {
        $keys = [
            'Black', 'White', 'Charcoal', 'Gray', 'Navy', 'Blue', 'Sky Blue',
            'Teal', 'Emerald', 'Olive', 'Red', 'Maroon', 'Orange', 'Mustard',
            'Yellow', 'Pink', 'Purple', 'Brown', 'Tan', 'Beige', 'Cream',
        ];

        return array_map(
            fn (string $name): array => ['name' => $name, 'hex' => self::PRESETS[$name]],
            $keys,
        );
    }

    /**
     * Full lookup map (lowercase name => hex) for JS sync and matching.
     *
     * @return array<string, string>
     */
    public static function lookupMap(): array
    {
        $map = [];

        foreach (self::PRESETS as $name => $hex) {
            $map[Str::lower($name)] = $hex;
        }

        return $map;
    }

    public static function normalizeHex(?string $hex): ?string
    {
        if (! is_string($hex)) {
            return null;
        }

        $trimmed = trim($hex);

        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) === 1) {
            return Str::upper($trimmed);
        }

        return null;
    }

    public static function guessHex(string $colorName): ?string
    {
        $normalized = Str::lower(trim($colorName));

        if ($normalized === '') {
            return null;
        }

        foreach (self::PRESETS as $name => $hex) {
            if (Str::lower($name) === $normalized) {
                return $hex;
            }
        }

        // Longest key match first so "Sky Blue" matches before "Blue" and "Rose Gold" before "Rose".
        $sorted = self::PRESETS;
        uksort($sorted, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($sorted as $name => $hex) {
            if (Str::contains($normalized, Str::lower($name))) {
                return $hex;
            }
        }

        return null;
    }

    public static function resolveHex(string $colorName, ?string $colorHex = null): string
    {
        return self::normalizeHex($colorHex)
            ?? self::guessHex($colorName)
            ?? '#9CA8A2';
    }
}
