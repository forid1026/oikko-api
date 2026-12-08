<?php
namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Blog extends Model
{
    use ResolvesImages;

    protected $fillable = [
        'blog_category_id', 'title', 'slug', 'excerpt', 'content',
        'featured_image', 'alter_txt',
        'meta_title', 'meta_keywords', 'meta_description',
        'is_published', 'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /** JSON-LD schema blocks for this post (table blog_schemas). */
    public function schemas(): HasMany
    {
        return $this->hasMany(BlogSchema::class)->orderBy('sort_order')->orderBy('id');
    }

    protected function featuredImageUrl(): Attribute
    {
        return Attribute::get(fn() => $this->publicUrl($this->featured_image));
    }

    /** Published and not scheduled for the future. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /** One of: published, scheduled, draft. */
    public function state(): string
    {
        if (! $this->is_published) {
            return 'draft';
        }

        return $this->published_at && $this->published_at->isFuture() ? 'scheduled' : 'published';
    }
}
