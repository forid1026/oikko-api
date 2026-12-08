<?php

namespace App\Http\Controllers\Admin;

use App\Models\ImpactTier;
use Illuminate\Database\Eloquent\Model;

class ImpactTierController extends ResourceController
{
    use Concerns;

    protected function model(): string { return ImpactTier::class; }
    protected function route(): string { return 'impact-tiers'; }
    protected function labels(): array { return ['impact card', 'What a gift does']; }
    protected function icon(): string { return 'coins'; }
    protected function searchable(): array { return ['amount', 'title']; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'amount', 'label' => 'Amount', 'type' => 'text', 'section' => 'Card', 'rules' => ['required', 'string', 'max:50'], 'placeholder' => '৫০০ টাকা'],
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'section' => 'Card', 'rules' => ['required', 'string', 'max:255'], 'placeholder' => 'একটি পরিবারের খাবার'],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'section' => 'Card'],
            ...$this->visibility(),
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Amount', 'type' => 'badge', 'value' => fn ($m) => $m->amount],
            ['label' => 'What it does', 'type' => 'title', 'value' => fn ($m) => $m->title, 'sub' => fn ($m) => $m->description],
        ];
    }
}
