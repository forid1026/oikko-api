<?php

namespace App\Http\Controllers\Admin;

use App\Models\GalleryItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends ResourceController
{
    use Concerns;

    protected function model(): string { return GalleryItem::class; }
    protected function route(): string { return 'gallery'; }
    protected function labels(): array { return ['photo', 'Gallery']; }
    protected function icon(): string { return 'camera'; }
    protected function searchable(): array { return ['alt', 'caption']; }
    protected function with(): array { return ['category']; }
    protected function filters(): array { return $this->categoryFilter(); }
    protected function title(Model $item): string { return (string) $item->alt; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'image', 'label' => 'Photo', 'type' => 'image', 'section' => 'Photo', 'folder' => 'gallery',
                'rules' => $item?->image ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']],
            ['name' => 'alt', 'label' => 'Alt text', 'type' => 'text', 'section' => 'Photo', 'rules' => ['required', 'string', 'max:255'], 'hint' => 'Describe the photo (for screen readers and SEO).'],
            ['name' => 'caption', 'label' => 'Caption', 'type' => 'text', 'section' => 'Photo', 'hint' => 'Optional. Shown in the lightbox.'],
            ['name' => 'project_category_id', 'label' => 'Category', 'type' => 'select', 'col' => 'side', 'section' => 'Visibility', 'options' => $this->categoryOptions(), 'rules' => ['required', 'integer', 'exists:project_categories,id']],
            ...$this->visibility(),
        ];
    }

    /** Width and height are read from the photo, so the masonry grid does not jump. */
    protected function prepare(array $data, ?Model $item, Request $request): array
    {
        $path = $data['image'] ?? $item?->image;
        if ($path && ($request->hasFile('image') || ! $item?->width)) {
            $size = @getimagesize(Storage::disk('public')->path($path));
            if ($size) {
                [$data['width'], $data['height']] = $size;
            }
        }

        return $data;
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Photo', 'type' => 'image', 'value' => fn ($m) => $m->fileUrl('image')],
            ['label' => 'Alt text', 'type' => 'title', 'value' => fn ($m) => $m->alt, 'sub' => fn ($m) => $m->caption ?: 'No caption'],
            ['label' => 'Category', 'type' => 'dot', 'value' => fn ($m) => $this->categoryDot($m)],
            ['label' => 'Size', 'value' => fn ($m) => $m->width ? "{$m->width} × {$m->height}" : null],
        ];
    }
}
