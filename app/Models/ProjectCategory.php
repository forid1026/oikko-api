<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectCategory extends Model
{
    /** Colours and icons the frontend knows (app/assets/css/main.css, AppIcon.vue). */
    public const COLORS = ['blue', 'orange', 'sky', 'pink', 'green', 'selfreliance', 'navy'];
    public const ICONS  = ['book', 'food', 'shirt', 'alert', 'leaf', 'home', 'heart', 'users'];

    protected $fillable = ['key', 'label', 'color', 'icon', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function toApi(): array
    {
        return ['key' => $this->key, 'label' => $this->label, 'color' => $this->color, 'icon' => $this->icon];
    }
}
