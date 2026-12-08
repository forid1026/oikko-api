<?php

namespace App\Http\Controllers\Admin;

use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ProjectController extends ResourceController
{
    use Concerns;

    protected function model(): string { return Project::class; }
    protected function route(): string { return 'projects'; }
    protected function labels(): array { return ['project', 'Projects']; }
    protected function icon(): string { return 'hand-holding-heart'; }
    protected function searchable(): array { return ['title', 'slug', 'location']; }
    protected function with(): array { return ['category']; }
    protected function toggleField(): ?string { return 'is_published'; }
    protected function toggleLabels(): array { return ['Published', 'Draft']; }
    protected function slug(): ?array { return ['slug', 'title']; }

    protected function filters(): array
    {
        return $this->categoryFilter() + [
            'state' => ['label' => 'All statuses', 'options' => Project::STATUSES, 'apply' => fn ($q, $v) => $q->where('status', $v)],
        ];
    }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Project', 'rules' => ['required', 'string', 'max:255'], 'slug_from' => true],
            ['name' => 'slug', 'label' => 'Slug (URL)', 'type' => 'slug', 'section' => 'Project', 'hint' => 'Lowercase English, e.g. <code>flood-relief</code> → /projects/flood-relief. Empty = made from the title.'],
            ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'section' => 'Project', 'hint' => 'Shown on project cards.'],
            ['name' => 'goal', 'label' => 'Goal', 'type' => 'textarea', 'section' => 'Project', 'rows' => 2],
            ['name' => 'outcomes', 'label' => 'Outcomes', 'type' => 'list', 'section' => 'Project', 'add' => 'Add outcome'],
            ['name' => 'content', 'label' => 'Details', 'type' => 'richtext', 'section' => 'Project'],

            ['name' => 'date', 'label' => 'Date', 'type' => 'text', 'section' => 'Facts', 'placeholder' => '2024-03-15', 'hint' => 'Any format with a 4-digit year (2024-03-15, ২০২৪, ১৫ মার্চ ২০২৪). The year puts the project in the "work by year" tabs.'],
            ['name' => 'location', 'label' => 'Location', 'type' => 'text', 'section' => 'Facts'],
            ['name' => 'beneficiaries', 'label' => 'Beneficiaries', 'type' => 'text', 'section' => 'Facts', 'placeholder' => '১,২০০ জন'],
            ['name' => 'team', 'label' => 'Team members', 'type' => 'list', 'section' => 'Facts', 'add' => 'Add name'],

            ['name' => 'gallery', 'label' => 'Photos', 'type' => 'gallery', 'section' => 'Gallery', 'folder' => 'projects'],

            ['name' => 'meta_title', 'label' => 'Meta title', 'type' => 'text', 'section' => 'SEO'],
            ['name' => 'meta_keywords', 'label' => 'Meta keywords', 'type' => 'text', 'section' => 'SEO'],
            ['name' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'section' => 'SEO'],

            ['name' => 'is_published', 'label' => 'Published', 'type' => 'toggle', 'col' => 'side', 'section' => 'Publishing', 'hint' => 'Drafts are not returned by the API.'],
            ['name' => 'is_featured', 'label' => 'Featured on home', 'type' => 'toggle', 'col' => 'side', 'section' => 'Publishing', 'hint' => 'Ongoing + featured projects appear in the home carousel.'],
            ['name' => 'project_category_id', 'label' => 'Category', 'type' => 'select', 'col' => 'side', 'section' => 'Publishing', 'options' => $this->categoryOptions(), 'rules' => ['required', 'integer', 'exists:project_categories,id']],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 'side', 'section' => 'Publishing', 'options' => Project::STATUSES, 'rules' => ['required', Rule::in(array_keys(Project::STATUSES))]],
            ['name' => 'sort_order', 'label' => 'Position', 'type' => 'number', 'col' => 'side', 'section' => 'Publishing', 'placeholder' => 'Auto (adds to the end)', 'hint' => 'Also sets previous / next project links.'],

            ['name' => 'cover', 'label' => 'Cover image', 'type' => 'image', 'col' => 'side', 'section' => 'Cover image', 'folder' => 'projects'],
            ['name' => 'cover_alt', 'label' => 'Cover alt text', 'type' => 'text', 'col' => 'side', 'section' => 'Cover image'],
        ];
    }

    protected function newItem(): Model
    {
        return new Project(['is_published' => true, 'status' => 'ongoing']);
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Cover', 'type' => 'image', 'value' => fn ($m) => $m->fileUrl('cover')],
            ['label' => 'Project', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => '/projects/' . $m->slug],
            ['label' => 'Category', 'type' => 'dot', 'value' => fn ($m) => $this->categoryDot($m)],
            ['label' => 'Status', 'type' => 'badge', 'value' => fn ($m) => $m->statusLabel() . ($m->is_featured ? ' · ★' : '')],
            ['label' => 'Year', 'value' => fn ($m) => $m->year()],
        ];
    }
}
