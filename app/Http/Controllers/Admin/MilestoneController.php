<?php

namespace App\Http\Controllers\Admin;

use App\Models\Milestone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class MilestoneController extends ResourceController
{
    use Concerns;

    public const COLORS = ['blue' => 'Blue', 'green' => 'Green', 'sky' => 'Sky', 'orange' => 'Orange', 'pink' => 'Pink'];

    protected function model(): string { return Milestone::class; }
    protected function route(): string { return 'milestones'; }
    protected function labels(): array { return ['milestone', 'Milestones']; }
    protected function icon(): string { return 'flag'; }
    protected function searchable(): array { return ['year', 'title']; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'year', 'label' => 'Year', 'type' => 'text', 'section' => 'Milestone', 'rules' => ['required', 'string', 'max:20'], 'placeholder' => '২০১৫'],
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Milestone', 'rules' => ['required', 'string', 'max:255']],
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea', 'section' => 'Milestone', 'hint' => '1–2 lines.'],
            ['name' => 'color', 'label' => 'Colour', 'type' => 'select', 'col' => 'side', 'section' => 'Visibility', 'options' => self::COLORS, 'rules' => ['required', Rule::in(array_keys(self::COLORS))]],
            ...$this->visibility(hint: 'Up to 10 show in the slider; more add an "all milestones" button.'),
        ];
    }

    protected function newItem(): Model
    {
        return new Milestone(['is_active' => true, 'color' => 'blue']);
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Year', 'type' => 'badge', 'value' => fn ($m) => $m->year],
            ['label' => 'Milestone', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => $m->text],
            ['label' => 'Colour', 'type' => 'dot', 'value' => fn ($m) => [$m->color, self::COLORS[$m->color] ?? $m->color]],
        ];
    }
}
