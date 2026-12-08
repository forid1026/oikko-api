<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProjectCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ProjectCategoryController extends ResourceController
{
    protected function model(): string { return ProjectCategory::class; }
    protected function route(): string { return 'project-categories'; }
    protected function labels(): array { return ['category', 'Project categories']; }
    protected function icon(): string { return 'tags'; }
    protected function searchable(): array { return ['label', 'key']; }
    protected function toggleField(): ?string { return null; }
    protected function title(Model $item): string { return (string) $item->label; }

    protected function fields(?Model $item): array
    {
        $opts = fn (array $list) => array_combine($list, array_map('ucfirst', $list));

        return [
            ['name' => 'label', 'label' => 'Name (Bangla)', 'type' => 'text', 'section' => 'Category', 'rules' => ['required', 'string', 'max:100'], 'placeholder' => 'শিক্ষা'],
            ['name' => 'key', 'label' => 'Key', 'type' => 'text', 'section' => 'Category',
                'rules' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/', Rule::unique('project_categories', 'key')->ignore($item?->id)],
                'hint'  => 'Lowercase English, e.g. <code>education</code>. The website uses it for colours and filters, so do not change it later.'],
            ['name' => 'color', 'label' => 'Colour', 'type' => 'select', 'col' => 'side', 'section' => 'Look', 'options' => $opts(ProjectCategory::COLORS), 'rules' => ['required', Rule::in(ProjectCategory::COLORS)]],
            ['name' => 'icon', 'label' => 'Icon', 'type' => 'select', 'col' => 'side', 'section' => 'Look', 'options' => $opts(ProjectCategory::ICONS), 'rules' => ['required', Rule::in(ProjectCategory::ICONS)]],
            ['name' => 'sort_order', 'label' => 'Position', 'type' => 'number', 'col' => 'side', 'section' => 'Look', 'placeholder' => 'Auto'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Category', 'type' => 'title', 'value' => fn ($m) => $m->label, 'sub' => fn ($m) => $m->key],
            ['label' => 'Colour', 'type' => 'dot', 'value' => fn ($m) => [$m->color, ucfirst($m->color)]],
            ['label' => 'Icon', 'value' => fn ($m) => $m->icon],
            ['label' => 'Projects', 'value' => fn ($m) => $m->projects()->count()],
        ];
    }
}
