<?php

namespace App\Domains\Catalog\Domain;

/**
 * Installation guide of a roof-tile product: for each roof type, a fixed number
 * of steps, each with a title and an image path. Stored on products.installation_steps.
 */
final class ProductInstallationSteps
{
    public const ROOF_TYPES = [
        'be_tong' => 'Mái bê tông',
        'go' => 'Mái gỗ',
    ];

    public const STEP_COUNT = 3;

    /** Product types whose detail page shows the roof installation guide. */
    public const SUPPORTED_TYPES = ['ngoi_am_duong_ct', 'ngoi_hai_van_mieu_ct', 'ngoi_hai_co_ct'];

    public static function supports(string $type): bool
    {
        return in_array($type, self::SUPPORTED_TYPES, true);
    }

    /**
     * Every roof type with exactly STEP_COUNT steps, missing ones blank.
     *
     * @return array<string, list<array{title: string, image: ?string}>>
     */
    public static function normalize(mixed $stored): array
    {
        $stored = is_array($stored) ? $stored : [];
        $result = [];
        foreach (array_keys(self::ROOF_TYPES) as $roof) {
            $steps = is_array($stored[$roof] ?? null) ? array_values($stored[$roof]) : [];
            for ($i = 0; $i < self::STEP_COUNT; $i++) {
                $step = is_array($steps[$i] ?? null) ? $steps[$i] : [];
                $image = trim((string) ($step['image'] ?? ''));
                $result[$roof][$i] = [
                    'title' => trim((string) ($step['title'] ?? '')),
                    'image' => $image !== '' ? $image : null,
                ];
            }
        }

        return $result;
    }

    /**
     * Filled steps only, keyed by their step index, and only the roof types
     * that keep at least one step: what the client page shows.
     *
     * @return array<string, array<int, array{title: string, image: ?string}>>
     */
    public static function filled(mixed $stored): array
    {
        $result = [];
        foreach (self::normalize($stored) as $roof => $steps) {
            $steps = array_filter($steps, fn (array $step) => $step['title'] !== '' || $step['image'] !== null);
            if ($steps !== []) {
                $result[$roof] = $steps;
            }
        }

        return $result;
    }
}
