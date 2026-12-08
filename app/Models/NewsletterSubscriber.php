<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A form sent from the website. Admin follows it up with a status and a private note. */
class NewsletterSubscriber extends Model
{
    public const STATUSES = ['subscribed', 'unsubscribed'];

    protected $fillable = ['email', 'status', 'admin_note', 'ip_address'];
}
