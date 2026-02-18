<?php

namespace Modules\Catalog\App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * Casts string or JSON to translatable array [locale => value].
 * Handles legacy varchar columns (string) and json columns.
 */
class TranslatableAttribute implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            $locale = config('app.fallback_locale', 'en');
            return [$locale => $value];
        }
        return null;
    }

    public function set($model, string $key, $value, array $attributes): ?string
    {
        if ($value === null || $value === []) {
            return null;
        }
        if (is_array($value)) {
            return json_encode($value);
        }
        if (is_string($value)) {
            $locale = config('app.fallback_locale', 'en');
            return json_encode([$locale => $value]);
        }
        return null;
    }
}
