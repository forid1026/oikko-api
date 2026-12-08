<?php

namespace App\Http\Controllers\Admin;

use App\Models\NewsletterSubscriber;

class SubscriberController extends InboxController
{
    protected function model(): string { return NewsletterSubscriber::class; }
    protected function route(): string { return 'subscribers'; }
    protected function labels(): array { return ['subscriber', 'Newsletter']; }
    protected function icon(): string { return 'paper-plane'; }
    protected function searchable(): array { return ['email']; }

    protected function columns(): array
    {
        return ['Email' => fn ($m) => $m->email];
    }

    protected function details(): array
    {
        return ['Email' => fn ($m) => $m->email];
    }
}
