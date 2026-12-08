<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A form sent from the website. Admin follows it up with a status and a private note. */
class JoinRequest extends Model
{
    public const STATUSES = ['new', 'contacted', 'joined', 'closed'];

    protected $fillable = ['join_type_id', 'type_title', 'name', 'contact', 'area', 'note', 'status', 'admin_note', 'ip_address', 'user_agent'];
}
