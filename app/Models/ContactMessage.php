<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A form sent from the website. Admin follows it up with a status and a private note. */
class ContactMessage extends Model
{
    public const STATUSES = ['new', 'read', 'replied', 'closed'];

    protected $fillable = ['name', 'contact', 'subject', 'message', 'status', 'admin_note', 'ip_address', 'user_agent'];
}
