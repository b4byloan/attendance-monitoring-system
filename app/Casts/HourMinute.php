<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Normalises "time" columns to H:i.
 *
 * The database stores time values as HH:MM:SS, but the settings form renders
 * them into <input type="time"> and validates them as H:i. Browsers happily
 * submit "08:00:00" back, which failed the H:i rule even when nothing changed.
 * Reading and writing through this cast keeps the value at HH:MM everywhere.
 */
class HourMinute implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::normalize((string) $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::normalize((string) $value);
    }

    /**
     * Accept HH:MM, H:MM and HH:MM:SS(.ffffff) and return HH:MM.
     */
    public static function normalize(string $value): string
    {
        $value = trim($value);

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2}(?:\.\d+)?)?$/', $value, $matches) === 1) {
            return str_pad($matches[1], 2, '0', STR_PAD_LEFT).':'.$matches[2];
        }

        return $value;
    }
}
