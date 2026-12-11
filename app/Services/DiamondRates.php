<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Diamond rates the store sets itself (Admin → Diamond rates), in rupees. When any are saved they are shown on the Live
 * rates and Diamond pages instead of the converted guide. Stored as one JSON setting, so there is no extra table.
 */
class DiamondRates
{
    public const KEY = 'diamond_rates';

    public const UNITS = ['carat' => 'per carat', 'stone' => 'per stone', 'gram' => 'per gram'];

    /** @return array{rows: array<int, array{label: string, low: int, high: int, unit: string}>, note: string, source: string, updated_on: ?string} */
    public static function stored(): array
    {
        $data = json_decode((string) setting(self::KEY, ''), true);
        $data = is_array($data) ? $data : [];

        return [
            'rows' => array_values(array_filter($data['rows'] ?? [], fn ($r) => ! empty($r['label']) && isset($r['low'], $r['high']))),
            'note' => (string) ($data['note'] ?? ''),
            'source' => (string) ($data['source'] ?? ''),
            'updated_on' => $data['updated_on'] ?? null,
        ];
    }

    /** The saved rates ready for display, or null when none are saved. */
    public static function manual(): ?array
    {
        $data = self::stored();
        if ($data['rows'] === []) {
            return null;
        }

        $data['updated'] = $data['updated_on'] ? Carbon::parse($data['updated_on']) : null;

        return $data;
    }

    public static function save(array $rows, ?string $note, ?string $source, ?string $updatedOn): void
    {
        Setting::set(self::KEY, json_encode([
            'rows' => array_values($rows),
            'note' => (string) $note,
            'source' => (string) $source,
            'updated_on' => $updatedOn ?: now()->toDateString(),
        ], JSON_UNESCAPED_UNICODE));
    }
}