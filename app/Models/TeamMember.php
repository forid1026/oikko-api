<?php

namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use ResolvesImages, Sortable;

    public const GROUPS = ['founder' => 'Founder', 'executive' => 'Executive committee', 'member' => 'Member'];

    protected $fillable = ['name', 'name_en', 'role', 'group', 'photo', 'facebook', 'quote', 'focus', 'zoom', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer', 'zoom' => 'float'];
}
