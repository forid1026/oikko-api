<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogSchema extends Model
{
    protected $fillable = ['blog_id', 'schema_markup', 'sort_order'];

    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }

    /**
     * The JSON-LD documents in a stored/pasted text. Accepts raw JSON, or one or
     * more <script type="application/ld+json">…</script> blocks (a single field
     * may hold several). Returns a list of arrays, or null if any part is not valid JSON.
     */
    public static function decode(?string $markup): ?array
    {
        $markup = trim((string) $markup);

        if (preg_match_all('~<script\b[^>]*>(.*?)</script>~is', $markup, $m)) {
            $parts = $m[1];
        } else {
            $parts = [$markup];
        }

        $docs = [];
        foreach ($parts as $part) {
            $data = json_decode(trim($part), true);
            if (! is_array($data)) {
                return null;
            }
            $docs[] = $data;
        }

        return $docs ?: null;
    }
}
