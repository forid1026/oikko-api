<?php

namespace App\Http\Controllers\Admin;

use App\Models\Donation;
use Illuminate\Database\Eloquent\Model;

/** Donors tell us what they sent; the admin checks the bank / bKash statement and marks it verified. */
class DonationController extends InboxController
{
    public const METHODS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'bank' => 'Bank'];

    protected function model(): string { return Donation::class; }
    protected function route(): string { return 'donations'; }
    protected function labels(): array { return ['donation', 'Donations']; }
    protected function icon(): string { return 'hand-holding-dollar'; }
    protected function searchable(): array { return ['name', 'contact', 'trx_id', 'fund_title']; }

    protected function statusChanged(Model $item, string $status): array
    {
        return ['verified_at' => $status === 'verified' ? now() : null];
    }

    protected function columns(): array
    {
        return [
            'Donor'  => fn ($m) => $m->name ?: 'Anonymous',
            'Amount' => fn ($m) => '৳ ' . number_format($m->amount),
            'Fund'   => fn ($m) => $m->fund_title,
            'Method' => fn ($m) => self::METHODS[$m->method] ?? $m->method,
            'TrxID'  => fn ($m) => $m->trx_id,
        ];
    }

    protected function details(): array
    {
        return [
            'Amount'         => fn ($m) => '৳ ' . number_format($m->amount),
            'Fund'           => fn ($m) => $m->fund_title,
            'Method'         => fn ($m) => self::METHODS[$m->method] ?? $m->method,
            'Transaction ID' => fn ($m) => $m->trx_id,
            'Name'           => fn ($m) => $m->name ?: 'Wants to stay anonymous',
            'Contact'        => fn ($m) => $m->contact,
            'Verified'       => fn ($m) => $m->verified_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') ?? 'Not yet',
        ];
    }
}
