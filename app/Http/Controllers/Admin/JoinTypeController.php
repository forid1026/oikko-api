<?php

namespace App\Http\Controllers\Admin;

use App\Models\JoinType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class JoinTypeController extends ResourceController
{
    use Concerns;

    public const ICONS = ['heart' => 'Heart', 'users' => 'Users', 'megaphone' => 'Megaphone', 'book' => 'Book', 'leaf' => 'Leaf', 'home' => 'Home'];
    public const TONES = ['blue' => 'Blue', 'orange' => 'Orange', 'pink' => 'Pink', 'green' => 'Green', 'sky' => 'Sky'];

    protected function model(): string { return JoinType::class; }
    protected function route(): string { return 'join-types'; }
    protected function labels(): array { return ['way to join', 'Ways to join']; }
    protected function icon(): string { return 'user-plus'; }
    protected function searchable(): array { return ['title', 'key']; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Way to join', 'rules' => ['required', 'string', 'max:150']],
            ['name' => 'key', 'label' => 'Key', 'type' => 'text', 'section' => 'Way to join', 'hint' => 'Lowercase English, e.g. <code>volunteer</code> (used in /join?type=volunteer).',
                'rules' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/', Rule::unique('join_types', 'key')->ignore($item?->id)]],
            ['name' => 'text', 'label' => 'Text', 'type' => 'textarea', 'section' => 'Way to join'],
            ['name' => 'icon', 'label' => 'Icon', 'type' => 'select', 'col' => 'side', 'section' => 'Look', 'options' => self::ICONS, 'rules' => ['required', Rule::in(array_keys(self::ICONS))]],
            ['name' => 'tone', 'label' => 'Colour', 'type' => 'select', 'col' => 'side', 'section' => 'Look', 'options' => self::TONES, 'rules' => ['required', Rule::in(array_keys(self::TONES))]],
            ...$this->visibility(),
        ];
    }

    protected function newItem(): Model
    {
        return new JoinType(['is_active' => true, 'icon' => 'heart', 'tone' => 'blue']);
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Way to join', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => $m->key],
            ['label' => 'Colour', 'type' => 'dot', 'value' => fn ($m) => [$m->tone, self::TONES[$m->tone] ?? $m->tone]],
            ['label' => 'Requests', 'value' => fn ($m) => \App\Models\JoinRequest::where('join_type_id', $m->id)->count()],
        ];
    }
}
