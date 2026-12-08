<?php

namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class JoinType extends Model
{
    use ResolvesImages, Sortable;

    protected $fillable = ['key', 'title', 'text', 'icon', 'tone', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];
}
