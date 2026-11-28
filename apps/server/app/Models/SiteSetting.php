<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * Cache key for site settings dictionary.
     */
    public const CACHE_KEY = 'site_settings_all_dict';

    /**
     * Get a setting by key with fallback default value.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::getDictionary();
        if (!array_key_exists($key, $all) || $all[$key] === null) {
            return $default;
        }

        $val = $all[$key];

        // Try decoding JSON if possible
        $decoded = json_decode($val, true);
        if (json_last_error() === JSON_ERROR_NONE && !is_numeric($val)) {
            return $decoded;
        }

        return $val;
    }

    /**
     * Get an encrypted setting decrypted, with fallback default value.
     */
    public static function getEncrypted(string $key, ?string $default = null): ?string
    {
        $raw = static::get($key);
        if (empty($raw)) {
            return $default;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            // Return raw value if not encrypted (e.g. legacy plain text or test mock)
            return $raw;
        }
    }

    /**
     * Set a setting by key.
     */
    public static function set(string $key, mixed $value, string $group = 'general'): self
    {
        $formattedValue = is_array($value) || is_object($value) ? json_encode($value) : (string) $value;

        $record = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $formattedValue,
                'group' => $group,
            ]
        );

        Cache::forget(self::CACHE_KEY);

        return $record;
    }

    /**
     * Set an encrypted setting by key.
     * If $value is empty, keeps existing record without overwriting.
     */
    public static function setEncrypted(string $key, ?string $value, string $group = 'general'): ?self
    {
        if ($value === null || $value === '' || str_contains($value, '••••')) {
            return static::where('key', $key)->first();
        }

        $encrypted = Crypt::encryptString($value);

        return static::set($key, $encrypted, $group);
    }

    /**
     * Get a safely masked representation of a secret setting (e.g. sk_test_••••••••3a4f).
     */
    public static function getMasked(string $key, int $visibleTail = 4): string
    {
        $plain = static::getEncrypted($key);
        if (empty($plain)) {
            return '';
        }

        $length = strlen($plain);
        if ($length <= $visibleTail + 4) {
            return '••••••••';
        }

        $prefix = '';
        if (str_starts_with($plain, 'sk_test_')) {
            $prefix = 'sk_test_';
        } elseif (str_starts_with($plain, 'sk_live_')) {
            $prefix = 'sk_live_';
        } elseif (str_starts_with($plain, 'pk_test_')) {
            $prefix = 'pk_test_';
        } elseif (str_starts_with($plain, 'pk_live_')) {
            $prefix = 'pk_live_';
        } elseif (str_starts_with($plain, 'whsec_')) {
            $prefix = 'whsec_';
        }

        $tail = substr($plain, -$visibleTail);
        return $prefix . '••••••••' . $tail;
    }

    /**
     * Get cached dictionary of all settings.
     */
    public static function getDictionary(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, 3600, function () {
                return static::pluck('value', 'key')->toArray();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Get all settings grouped by group name.
     */
    public static function getAllGrouped(): array
    {
        return static::all()->groupBy('group')->map(function ($items) {
            return $items->pluck('value', 'key');
        })->toArray();
    }
}
