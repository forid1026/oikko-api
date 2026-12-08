<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactMessage;

class ContactMessageController extends InboxController
{
    protected function model(): string { return ContactMessage::class; }
    protected function route(): string { return 'contacts'; }
    protected function labels(): array { return ['message', 'Contact messages']; }
    protected function icon(): string { return 'envelope'; }
    protected function searchable(): array { return ['name', 'contact', 'subject', 'message']; }

    protected function columns(): array
    {
        return [
            'Name'    => fn ($m) => $m->name,
            'Contact' => fn ($m) => $m->contact,
            'Subject' => fn ($m) => \Illuminate\Support\Str::limit($m->subject, 50),
        ];
    }

    protected function details(): array
    {
        return [
            'Name'    => fn ($m) => $m->name,
            'Contact' => fn ($m) => $m->contact,
            'Subject' => fn ($m) => $m->subject,
            'Message' => fn ($m) => $m->message,
        ];
    }
}
