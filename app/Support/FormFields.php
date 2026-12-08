<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One field list drives the admin form, its validation and what is saved.
 *
 * A field: ['name', 'label', 'type', 'rules'?, 'hint'?, 'section'?, 'col' => 'main'|'side', 'options'?, 'folder'?, 'fields'? (pairs)]
 * Types: text, email, url, number, textarea, richtext, select, toggle, slug, image, gallery, list, pairs.
 */
class FormFields
{
    public const IMAGE_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    /** Validation rules for every field. */
    public static function rules(array $fields): array
    {
        $rules = [];

        foreach ($fields as $f) {
            $n = $f['name'];

            switch ($f['type']) {
                case 'image':
                    $rules[$n]             = $f['rules'] ?? self::IMAGE_RULES;
                    $rules["{$n}_remove"]  = ['nullable', 'boolean'];
                    break;

                case 'gallery':
                    $rules["{$n}_keep"]    = ['nullable', 'array'];
                    $rules["{$n}_keep.*"]  = ['string', 'max:500'];
                    $rules["{$n}_new"]     = ['nullable', 'array', 'max:30'];
                    $rules["{$n}_new.*"]   = self::IMAGE_RULES;
                    break;

                case 'list':
                    $rules[$n]             = ['nullable', 'array', 'max:50'];
                    $rules["{$n}.*"]       = $f['item_rules'] ?? ['nullable', 'string', 'max:2000'];
                    break;

                case 'pairs':
                    $rules[$n]             = ['nullable', 'array', 'max:50'];
                    foreach ($f['fields'] as $sub) {
                        $rules["{$n}.*.{$sub['name']}"] = ['nullable', 'string', 'max:10000'];
                    }
                    break;

                case 'toggle':
                    $rules[$n] = ['nullable', 'boolean'];
                    break;

                case 'number':
                    $rules[$n] = $f['rules'] ?? ['nullable', 'integer', 'min:0', 'max:999999999'];
                    break;

                case 'select':
                    $rules[$n] = $f['rules'] ?? ['nullable', Rule::in(array_map('strval', array_keys($f['options'] ?? [])))];
                    break;

                case 'email':
                    $rules[$n] = $f['rules'] ?? ['nullable', 'email', 'max:150'];
                    break;

                case 'url':
                    // relative links (/about) are allowed as well as full URLs
                    $rules[$n] = $f['rules'] ?? ['nullable', 'string', 'max:1000', 'regex:~^(https?://|/|#|mailto:|tel:)~i'];
                    break;

                case 'slug':
                    $rules[$n] = $f['rules'] ?? ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];
                    break;

                case 'richtext':
                    $rules[$n] = $f['rules'] ?? ['nullable', 'string', 'max:500000'];
                    break;

                case 'textarea':
                    $rules[$n] = $f['rules'] ?? ['nullable', 'string', 'max:10000'];
                    break;

                default:
                    $rules[$n] = $f['rules'] ?? ['nullable', 'string', 'max:255'];
            }
        }

        return $rules;
    }

    /** Readable names for error messages ("The Title field is required."). */
    public static function attributes(array $fields): array
    {
        return collect($fields)->mapWithKeys(fn ($f) => [$f['name'] => $f['label']])->all();
    }

    /**
     * The values to save. Images are stored on the public disk; $current holds the saved values
     * (so a replaced or removed image file is deleted).
     */
    public static function data(array $fields, Request $request, array $current = [], string $folder = 'uploads'): array
    {
        $data = [];

        foreach ($fields as $f) {
            $n   = $f['name'];
            $dir = $f['folder'] ?? $folder;

            switch ($f['type']) {
                case 'image':
                    $old = $current[$n] ?? null;
                    if ($request->hasFile($n)) {
                        self::delete($old);
                        $data[$n] = $request->file($n)->store($dir, 'public');
                    } elseif ($request->boolean("{$n}_remove") && $old) {
                        self::delete($old);
                        $data[$n] = null;
                    }
                    break;

                case 'gallery':
                    $old  = array_values(array_filter((array) ($current[$n] ?? [])));
                    $keep = array_values(array_intersect((array) $request->input("{$n}_keep", []), $old));
                    foreach (array_diff($old, $keep) as $gone) {
                        self::delete($gone);
                    }
                    foreach ((array) $request->file("{$n}_new", []) as $file) {
                        if ($file instanceof UploadedFile) {
                            $keep[] = $file->store($dir, 'public');
                        }
                    }
                    $data[$n] = $keep;
                    break;

                case 'list':
                    $data[$n] = collect((array) $request->input($n, []))
                        ->map(fn ($v) => trim((string) $v))
                        ->filter(fn ($v) => $v !== '')
                        ->values()->all();
                    break;

                case 'pairs':
                    $keys     = array_column($f['fields'], 'name');
                    $data[$n] = collect((array) $request->input($n, []))
                        ->map(fn ($row) => collect($keys)->mapWithKeys(fn ($k) => [$k => trim((string) (($row[$k] ?? '') ?? ''))])->all())
                        ->filter(fn ($row) => implode('', $row) !== '')
                        ->values()->all();
                    break;

                case 'toggle':
                    $data[$n] = $request->boolean($n);
                    break;

                case 'number':
                    $v        = $request->input($n);
                    $data[$n] = ($v === null || $v === '') ? ($f['nullable'] ?? true ? null : 0) : (int) $v;
                    break;

                default:
                    $v        = $request->input($n);
                    $data[$n] = is_string($v) ? trim($v) : $v;
                    if ($data[$n] === '' && $f['type'] !== 'richtext') {
                        $data[$n] = null;
                    }
            }
        }

        return $data;
    }

    /** Deletes an uploaded file (paths that are not on the public disk, like full URLs, are left alone). */
    public static function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://', '/'])) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Stored path -> full public URL. Full URLs are returned as they are. */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : Storage::disk('public')->url($path);
    }

    /** Groups fields by column (main / side) and section title, keeping their order. */
    public static function layout(array $fields): array
    {
        $out = ['main' => [], 'side' => []];
        foreach ($fields as $f) {
            $out[$f['col'] ?? 'main'][$f['section'] ?? 'Details'][] = $f;
        }

        return $out;
    }
}
