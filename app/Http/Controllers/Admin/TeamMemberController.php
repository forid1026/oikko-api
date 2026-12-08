<?php

namespace App\Http\Controllers\Admin;

use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class TeamMemberController extends ResourceController
{
    use Concerns;

    protected function model(): string { return TeamMember::class; }
    protected function route(): string { return 'team'; }
    protected function labels(): array { return ['member', 'Team']; }
    protected function icon(): string { return 'users'; }
    protected function searchable(): array { return ['name', 'name_en', 'role']; }
    protected function title(Model $item): string { return (string) $item->name; }

    protected function filters(): array
    {
        return ['group' => ['label' => 'All groups', 'options' => TeamMember::GROUPS, 'apply' => fn ($q, $v) => $q->where('group', $v)]];
    }

    protected function newItem(): Model
    {
        return new TeamMember(['is_active' => true, 'group' => 'member']);
    }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Name (Bangla)', 'type' => 'text', 'section' => 'Member', 'rules' => ['required', 'string', 'max:150']],
            ['name' => 'name_en', 'label' => 'Name (English)', 'type' => 'text', 'section' => 'Member'],
            ['name' => 'role', 'label' => 'Role', 'type' => 'text', 'section' => 'Member', 'placeholder' => 'সভাপতি'],
            ['name' => 'group', 'label' => 'Group', 'type' => 'select', 'section' => 'Member', 'options' => TeamMember::GROUPS, 'rules' => ['required', Rule::in(array_keys(TeamMember::GROUPS))]],
            ['name' => 'facebook', 'label' => 'Facebook link', 'type' => 'url', 'section' => 'Member'],
            ['name' => 'quote', 'label' => 'Quote', 'type' => 'textarea', 'section' => 'Member', 'rows' => 2],
            ['name' => 'photo', 'label' => 'Photo', 'type' => 'image', 'col' => 'side', 'section' => 'Photo', 'folder' => 'team'],
            ['name' => 'focus', 'label' => 'Face position', 'type' => 'text', 'col' => 'side', 'section' => 'Photo', 'placeholder' => '58% 20%', 'hint' => 'Optional: where the face is (horizontal% vertical%).',
                'rules' => ['nullable', 'string', 'max:30', 'regex:/^\d{1,3}% \d{1,3}%$/']],
            ['name' => 'zoom', 'label' => 'Zoom', 'type' => 'text', 'col' => 'side', 'section' => 'Photo', 'placeholder' => '1.35', 'hint' => 'Optional: bring a far-away face closer (1 – 3).',
                'rules' => ['nullable', 'numeric', 'min:1', 'max:3']],
            ...$this->visibility(),
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Photo', 'type' => 'image', 'value' => fn ($m) => $m->fileUrl('photo')],
            ['label' => 'Name', 'type' => 'title', 'value' => fn ($m) => $m->name, 'sub' => fn ($m) => $m->name_en],
            ['label' => 'Role', 'value' => fn ($m) => $m->role],
            ['label' => 'Group', 'type' => 'badge', 'value' => fn ($m) => TeamMember::GROUPS[$m->group] ?? $m->group],
        ];
    }
}
