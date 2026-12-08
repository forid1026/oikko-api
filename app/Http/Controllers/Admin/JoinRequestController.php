<?php

namespace App\Http\Controllers\Admin;

use App\Models\JoinRequest;

class JoinRequestController extends InboxController
{
    protected function model(): string { return JoinRequest::class; }
    protected function route(): string { return 'join-requests'; }
    protected function labels(): array { return ['request', 'Join requests']; }
    protected function icon(): string { return 'user-plus'; }
    protected function searchable(): array { return ['name', 'contact', 'area', 'type_title']; }

    protected function columns(): array
    {
        return [
            'Name'    => fn ($m) => $m->name,
            'Wants to be' => fn ($m) => $m->type_title,
            'Contact' => fn ($m) => $m->contact,
            'Area'    => fn ($m) => $m->area,
        ];
    }

    protected function details(): array
    {
        return [
            'Wants to be' => fn ($m) => $m->type_title,
            'Name'        => fn ($m) => $m->name,
            'Contact'     => fn ($m) => $m->contact,
            'Area'        => fn ($m) => $m->area,
            'Message'     => fn ($m) => $m->note,
        ];
    }
}
