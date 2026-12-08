<?php

namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use App\Support\SettingGroups;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value settings, grouped (site, founder, donation, video). The fields of each group are in App\Support\SettingGroups.
 * Lists are stored as JSON. Read with Setting::group('site').
 */
class Setting extends Model
{
    use ResolvesImages;

    protected $fillable = ['group', 'key', 'value'];

    /** All values of a group, with the defaults for anything not saved yet. */
    public static function group(string $group): array
    {
        $fields = SettingGroups::fields($group);

        $stored = Cache::rememberForever("settings:{$group}", fn () => static::where('group', $group)->pluck('value', 'key')->all());

        $out = [];
        foreach ($fields as $f) {
            $raw = array_key_exists($f['name'], $stored) ? $stored[$f['name']] : null;
            $out[$f['name']] = $raw === null ? ($f['default'] ?? null) : static::decode($f, $raw);
        }

        return $out;
    }

    /** Saves the given values of a group (unknown keys are ignored). */
    public static function put(string $group, array $values): void
    {
        foreach (SettingGroups::fields($group) as $f) {
            if (! array_key_exists($f['name'], $values)) {
                continue;
            }
            $v = $values[$f['name']];
            if (is_array($v)) {
                $v = json_encode(array_values($v), JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($v)) {
                $v = $v ? '1' : '0';
            }
            static::updateOrCreate(['group' => $group, 'key' => $f['name']], ['value' => $v]);
        }

        Cache::forget("settings:{$group}");
    }

    private static function decode(array $field, string $raw): mixed
    {
        return match ($field['type']) {
            'list', 'pairs' => json_decode($raw, true) ?: [],
            'toggle'        => $raw === '1',
            'number'        => $raw === '' ? null : (int) $raw,
            default         => $raw,
        };
    }
}
