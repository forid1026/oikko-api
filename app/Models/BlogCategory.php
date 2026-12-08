<?php
namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogCategory extends Model
{
    use ResolvesImages;

    protected $fillable = ['name', 'slug', 'image', 'meta_title', 'meta_description'];

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class);
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn() => $this->publicUrl($this->image));
    }
}
