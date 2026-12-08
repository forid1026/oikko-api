<?php

namespace App\Http\Controllers\Admin;

use App\Models\Fund;
use Illuminate\Database\Eloquent\Model;

class FundController extends ResourceController
{
    use Concerns;

    protected function model(): string { return Fund::class; }
    protected function route(): string { return 'funds'; }
    protected function labels(): array { return ['fund', 'Funds']; }
    protected function icon(): string { return 'piggy-bank'; }
    protected function searchable(): array { return ['title', 'slug']; }
    protected function with(): array { return ['category']; }
    protected function slug(): ?array { return ['slug', 'title']; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Fund', 'rules' => ['required', 'string', 'max:255'], 'slug_from' => true],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'slug', 'section' => 'Fund', 'hint' => 'Used in /donate?fund=<b>slug</b>. Empty = made from the title.'],
            ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'section' => 'Fund'],
            ['name' => 'project_category_id', 'label' => 'Category', 'type' => 'select', 'section' => 'Fund', 'options' => $this->categoryOptions(), 'empty' => 'General fund (no category)'],
            ['name' => 'image', 'label' => 'Image', 'type' => 'image', 'col' => 'side', 'section' => 'Image', 'hint' => 'Optional.'],
            ...$this->visibility(),
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Image', 'type' => 'image', 'value' => fn ($m) => $m->fileUrl('image')],
            ['label' => 'Fund', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => $m->slug],
            ['label' => 'Category', 'type' => 'dot', 'value' => fn ($m) => $this->categoryDot($m) ?? ['navy', 'General']],
        ];
    }
}
