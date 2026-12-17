<?php

namespace App\Support;

use App\Modules\Core\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsRepository
{
    private const CACHE_KEY = 'kobanter.settings.all';

    private static ?array $memo = null;

    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        return self::$memo = Cache::remember(self::CACHE_KEY, 300, function () {
            if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()
                ->get()
                ->mapWithKeys(fn (Setting $s) => [$s->key => self::castValue($s->value, $s->type)])
                ->all();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'string', ?string $label = null): Setting
    {
        $stored = is_bool($value) ? ($value ? '1' : '0') : (is_array($value) ? json_encode($value) : (string) $value);

        $setting = Setting::updateOrCreate(
            ['key' => $key],
            array_filter([
                'group' => $group,
                'value' => $stored,
                'type' => $type,
                'label' => $label,
            ], fn ($v) => $v !== null)
        );

        Cache::forget(self::CACHE_KEY);

        return $setting;
    }

    public static function clearCache(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    private static function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'float' => (float) $value,
            'boolean' => in_array(strtolower($value), ['1', 'true', 'yes'], true),
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
