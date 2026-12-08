<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['title', 'slug', 'summary', 'content', 'is_active', 'meta_title', 'meta_keywords', 'meta_description'];

    protected $casts = ['is_active' => 'boolean'];
}
