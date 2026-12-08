<?php

namespace App\Http\Controllers\Admin;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PaymentMethodController extends ResourceController
{
    use Concerns;

    public const TONES = ['pink' => 'Pink (bKash)', 'orange' => 'Orange (Nagad)', 'blue' => 'Blue (Rocket)', 'green' => 'Green'];

    protected function model(): string { return PaymentMethod::class; }
    protected function route(): string { return 'payment-methods'; }
    protected function labels(): array { return ['number', 'Payment numbers']; }
    protected function icon(): string { return 'mobile-screen'; }
    protected function searchable(): array { return ['name', 'number', 'copy_value']; }
    protected function title(Model $item): string { return (string) $item->name; }

    protected function fields(?Model $item): array
    {
        return [
            ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'section' => 'Mobile banking', 'rules' => ['required', 'string', 'max:50'], 'placeholder' => 'bKash'],
            ['name' => 'key', 'label' => 'Key', 'type' => 'text', 'section' => 'Mobile banking', 'hint' => 'Lowercase English: <code>bkash</code>, <code>nagad</code>, <code>rocket</code>.',
                'rules' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9-]+$/', Rule::unique('payment_methods', 'key')->ignore($item?->id)]],
            ['name' => 'number', 'label' => 'Number (as shown)', 'type' => 'text', 'section' => 'Mobile banking', 'rules' => ['required', 'string', 'max:50'], 'placeholder' => '০১৭৩৮-৭৩৩৭৪৫'],
            ['name' => 'copy_value', 'label' => 'Number (copied)', 'type' => 'text', 'section' => 'Mobile banking', 'rules' => ['required', 'string', 'max:30', 'regex:/^[0-9+]+$/'], 'placeholder' => '01738733745',
                'hint' => 'English digits only. This is what the "copy" button puts on the clipboard. Check it twice.'],
            ['name' => 'account_type', 'label' => 'Account type', 'type' => 'select', 'section' => 'Mobile banking', 'options' => ['Personal' => 'Personal', 'Merchant' => 'Merchant', 'Agent' => 'Agent']],
            ['name' => 'tone', 'label' => 'Colour', 'type' => 'select', 'col' => 'side', 'section' => 'Visibility', 'options' => self::TONES, 'rules' => ['required', Rule::in(array_keys(self::TONES))]],
            ...$this->visibility(),
        ];
    }

    protected function newItem(): Model
    {
        return new PaymentMethod(['is_active' => true, 'tone' => 'pink']);
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Method', 'type' => 'title', 'value' => fn ($m) => $m->name, 'sub' => fn ($m) => $m->account_type ?: 'Account type not set'],
            ['label' => 'Shown', 'value' => fn ($m) => $m->number],
            ['label' => 'Copied', 'value' => fn ($m) => $m->copy_value],
        ];
    }
}
