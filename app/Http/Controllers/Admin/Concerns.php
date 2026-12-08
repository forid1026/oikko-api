<?php

namespace App\Http\Controllers\Admin;

use App\Models\ProjectCategory;

/** Small helpers shared by the module controllers. */
trait Concerns
{
    protected function categoryOptions(): array
    {
        return ProjectCategory::ordered()->pluck('label', 'id')->all();
    }

    protected function categoryFilter(): array
    {
        return ['category' => [
            'label'   => 'All categories',
            'options' => $this->categoryOptions(),
            'apply'   => fn ($q, $v) => $q->where('project_category_id', $v),
        ]];
    }

    /** Position + on/off switch, shown in the right column of every list form. */
    protected function visibility(string $toggleLabel = 'Show on website', string $toggle = 'is_active', ?string $hint = null): array
    {
        return [
            ['name' => $toggle, 'label' => $toggleLabel, 'type' => 'toggle', 'col' => 'side', 'section' => 'Visibility', 'hint' => $hint],
            ['name' => 'sort_order', 'label' => 'Position', 'type' => 'number', 'col' => 'side', 'section' => 'Visibility', 'placeholder' => 'Auto (adds to the end)', 'hint' => 'Small numbers first. You can also drag rows in the list.'],
        ];
    }

    protected function categoryDot($m): ?array
    {
        return $m->category ? [$m->category->color, $m->category->label] : null;
    }
}
