<?php

namespace App\Http\Controllers\Admin;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Model;

class PartnerController extends ResourceController
{
    use Concerns;

    protected function model(): string { return Partner::class; }
    protected function route(): string { return 'partners'; }
    protected function labels(): array { return ['partner', 'Partners']; }
    protected function icon(): string { return 'handshake'; }
    protected function searchable(): array { return ['name']; }
    protected function title(Model $item): string { return (string) $item->name; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'section' => 'Partner', 'rules' => ['required', 'string', 'max:150']],
            ['name' => 'url', 'label' => 'Website', 'type' => 'url', 'section' => 'Partner'],
            ['name' => 'logo', 'label' => 'Logo', 'type' => 'image', 'col' => 'side', 'section' => 'Logo', 'folder' => 'partners',
                'rules' => $item?->logo ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']],
            ...$this->visibility(hint: 'The home page section is hidden while no partner is live.'),
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Logo', 'type' => 'image', 'value' => fn ($m) => $m->fileUrl('logo')],
            ['label' => 'Partner', 'type' => 'title', 'value' => fn ($m) => $m->name, 'sub' => fn ($m) => $m->url],
        ];
    }
}
