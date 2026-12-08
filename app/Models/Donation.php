<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A form sent from the website. Admin follows it up with a status and a private note. */
class Donation extends Model
{
    public const STATUSES = ['pending', 'verified', 'rejected'];

    protected $casts = ['amount' => 'integer', 'verified_at' => 'datetime'];

    protected $fillable = ['fund_id', 'fund_title', 'amount', 'method', 'trx_id', 'name', 'contact', 'verified_at', 'status', 'admin_note', 'ip_address', 'user_agent'];
}
