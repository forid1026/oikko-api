<?php

namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    use ResolvesImages, Sortable;

    public const STATUSES = ['ongoing' => 'চলমান', 'completed' => 'সম্পন্ন'];

    protected $fillable = [
        'project_category_id', 'title', 'slug', 'status', 'date', 'location', 'beneficiaries',
        'summary', 'goal', 'outcomes', 'content', 'cover', 'cover_alt', 'gallery', 'team',
        'sort_order', 'is_featured', 'is_published', 'meta_title', 'meta_keywords', 'meta_description',
    ];

    protected $casts = [
        'outcomes'     => 'array',
        'gallery'      => 'array',
        'team'         => 'array',
        'is_featured'  => 'boolean',
        'is_published' => 'boolean',
        'sort_order'   => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * The year in the free-text date (2024-03-15, ২০২৪, ১৫ মার্চ ২০২৪), same idea as the frontend's projectYear().
     * Null when no 4-digit year is found (e.g. a "[তারিখ]" placeholder).
     */
    public function year(): ?int
    {
        $latin = strtr((string) $this->date, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)));

        return preg_match('/(?<!\d)(19|20)\d{2}(?!\d)/', $latin, $m) ? (int) $m[0] : null;
    }
}
