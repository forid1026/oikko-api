<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

class PageController extends ResourceController
{
    use Concerns;

    protected function model(): string { return Page::class; }
    protected function route(): string { return 'pages'; }
    protected function labels(): array { return ['page', 'Pages']; }
    protected function icon(): string { return 'file-lines'; }
    protected function searchable(): array { return ['title', 'slug']; }
    protected function sortable(): bool { return false; }
    protected function slug(): ?array { return ['slug', 'title']; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Page', 'rules' => ['required', 'string', 'max:255'], 'slug_from' => true],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'slug', 'section' => 'Page', 'hint' => 'e.g. <code>privacy</code> → GET /v1/pages/privacy'],
            ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'section' => 'Page', 'rows' => 2],
            ['name' => 'content', 'label' => 'Content', 'type' => 'richtext', 'section' => 'Page'],
            ['name' => 'meta_title', 'label' => 'Meta title', 'type' => 'text', 'section' => 'SEO'],
            ['name' => 'meta_keywords', 'label' => 'Meta keywords', 'type' => 'text', 'section' => 'SEO'],
            ['name' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'section' => 'SEO'],
            ['name' => 'is_active', 'label' => 'Published', 'type' => 'toggle', 'col' => 'side', 'section' => 'Publishing'],
        ];
    }

    protected function toggleLabels(): array { return ['Published', 'Hidden']; }

    protected function columns(): array
    {
        return [
            ['label' => 'Page', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => '/' . $m->slug],
            ['label' => 'Updated', 'value' => fn ($m) => $m->updated_at?->format('j M Y')],
        ];
    }
}
