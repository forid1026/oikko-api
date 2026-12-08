<?php

namespace App\Support;

use App\Models\Blog;
use App\Models\BlogSchema;
use App\Models\Fund;
use App\Models\GalleryItem;
use App\Models\JoinType;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PaymentMethod;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\TeamMember;

/**
 * Turns models into the JSON the Nuxt site reads.
 * Keys use the same camelCase names as the frontend's TypeScript types (app/types, app/data), so the
 * static data files can be swapped for API calls with few changes. Images are full URLs.
 */
class ApiPresenter
{
    public static function url(?string $path): ?string
    {
        return FormFields::url($path);
    }

    public static function category(?ProjectCategory $c): ?array
    {
        return $c?->toApi();
    }

    public static function slide(Slider $s): array
    {
        return [
            'id'       => $s->id,
            'category' => $s->category?->key,
            'title'    => $s->title,
            'text'     => $s->text,
            'href'     => $s->button_url,
            'cta'      => $s->button_text,
            'image'    => self::url($s->image),
            'imageAlt' => $s->image_alt ?: $s->title,
        ];
    }

    /** Card / list fields (ProjectItem in app/types/project.ts) */
    public static function projectItem(Project $p): array
    {
        return [
            'id'            => $p->id,
            'path'          => '/projects/' . $p->slug,
            'title'         => $p->title,
            'slug'          => $p->slug,
            'category'      => $p->category?->key,
            'categoryLabel' => $p->category?->label,
            'status'        => $p->status,
            'statusLabel'   => $p->statusLabel(),
            'summary'       => $p->summary,
            'beneficiaries' => $p->beneficiaries,
            'cover'         => self::url($p->cover),
            'coverAlt'      => $p->cover_alt ?: $p->title,
            'order'         => $p->sort_order,
            'date'          => $p->date,
            'year'          => $p->year(),
            'featured'      => $p->is_featured,
        ];
    }

    public static function project(Project $p, ?Project $prev = null, ?Project $next = null): array
    {
        return self::projectItem($p) + [
            'location' => $p->location,
            'goal'     => $p->goal,
            'outcomes' => array_values((array) $p->outcomes),
            'team'     => array_values((array) $p->team),
            'gallery'  => array_values(array_filter(array_map(fn ($g) => self::url($g), (array) $p->gallery))),
            'content'  => $p->content,
            'seo'      => self::seo($p),
            'prev'     => $prev ? ['title' => $prev->title, 'slug' => $prev->slug, 'path' => '/projects/' . $prev->slug] : null,
            'next'     => $next ? ['title' => $next->title, 'slug' => $next->slug, 'path' => '/projects/' . $next->slug] : null,
            'updatedAt'=> $p->updated_at?->toIso8601String(),
        ];
    }

    public static function fund(Fund $f): array
    {
        return [
            'id'       => $f->id,
            'slug'     => $f->slug,
            'title'    => $f->title,
            'summary'  => $f->summary,
            'category' => $f->category?->key ?? 'general',
            'image'    => self::url($f->image),
        ];
    }

    public static function galleryItem(GalleryItem $g): array
    {
        return [
            'id'       => 'g' . $g->id,
            'category' => $g->category?->key,
            'alt'      => $g->alt,
            'caption'  => (string) $g->caption,
            'src'      => self::url($g->image),
            'width'    => $g->width ?: 1200,
            'height'   => $g->height ?: 800,
        ];
    }

    public static function member(TeamMember $m): array
    {
        return array_filter([
            'id'       => $m->id,
            'name'     => $m->name,
            'nameEn'   => $m->name_en,
            'role'     => $m->role,
            'group'    => $m->group,
            'order'    => $m->sort_order,
            'photo'    => self::url($m->photo),
            'facebook' => $m->facebook,
            'quote'    => $m->quote,
            'focus'    => $m->focus,
            'zoom'     => $m->zoom ? (float) $m->zoom : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    public static function milestone(Milestone $m): array
    {
        return ['year' => $m->year, 'title' => $m->title, 'text' => (string) $m->text, 'color' => $m->color];
    }

    public static function partner(Partner $p): array
    {
        return ['name' => $p->name, 'logo' => self::url($p->logo), 'url' => $p->url];
    }

    public static function joinType(JoinType $j): array
    {
        return ['key' => $j->key, 'title' => $j->title, 'text' => (string) $j->text, 'icon' => $j->icon, 'tone' => $j->tone];
    }

    public static function paymentMethod(PaymentMethod $m): array
    {
        return [
            'id'          => $m->key,
            'name'        => $m->name,
            'number'      => $m->number,
            'copyValue'   => $m->copy_value,
            'accountType' => (string) $m->account_type,
            'tone'        => $m->tone,
        ];
    }

    /** PostItem in app/types/post.ts (+ content on the single post) */
    public static function post(Blog $b, bool $full = false): array
    {
        $out = [
            'id'          => $b->id,
            'path'        => '/blog/' . $b->slug,
            'slug'        => $b->slug,
            'title'       => $b->title,
            'summary'     => (string) $b->excerpt,
            'publishedAt' => $b->published_at?->format('Y-m-d'),
            'topic'       => $b->category?->name,
            'topicSlug'   => $b->category?->slug,
            'cover'       => self::url($b->featured_image),
            'coverAlt'    => $b->alter_txt ?: $b->title,
        ];

        if ($full) {
            $out += [
                'content'   => $b->content,
                'seo'       => self::seo($b),
                'schemas'   => $b->schemas->flatMap(fn ($s) => BlogSchema::decode($s->schema_markup) ?? [])->values(),
                'updatedAt' => $b->updated_at?->toIso8601String(),
            ];
        }

        return $out;
    }

    public static function page(Page $p, bool $full = false): array
    {
        return ['title' => $p->title, 'slug' => $p->slug, 'path' => '/' . $p->slug, 'summary' => $p->summary]
            + ($full ? ['content' => $p->content, 'seo' => self::seo($p), 'updatedAt' => $p->updated_at?->toIso8601String()] : []);
    }

    public static function site(): array
    {
        $s = Setting::group('site');

        return [
            'name'           => $s['name'],
            'nameEn'         => $s['name_en'],
            'tagline'        => $s['tagline'],
            'description'    => $s['description'],
            'url'            => $s['url'],
            'domain'         => parse_url((string) $s['url'], PHP_URL_HOST),
            'foundedYear'    => $s['founded_year'],
            'registration'   => (string) $s['registration'],
            'address'        => $s['address'],
            'email'          => $s['email'],
            'phoneDisplay'   => $s['phone_display'],
            'phoneHref'      => $s['phone_href'],
            'facebookPage'   => $s['facebook_page'],
            'facebookGroup'  => $s['facebook_group'],
            'mapsLink'       => $s['maps_link'],
            'mapsEmbed'      => $s['maps_embed'],
            'logo'           => self::url($s['logo']),
            'ogImage'        => self::url($s['og_image']) ?? self::url($s['logo']),
            'stats'          => ['people' => (int) $s['stats_people'], 'members' => (int) $s['stats_members']],
            'video'          => ['youtubeId' => (string) $s['video_youtube_id'], 'title' => $s['video_title']],
        ];
    }

    public static function founder(): array
    {
        $f = Setting::group('founder');

        return [
            'name'       => $f['name'],
            'nameEn'     => $f['name_en'],
            'role'       => $f['role'],
            'photo'      => self::url($f['photo']),
            'photoAlt'   => $f['photo_alt'],
            'pullQuote'  => (string) $f['pull_quote'],
            'shortQuote' => (string) $f['short_quote'],
            // "body" is split into paragraphs on empty lines (FounderSection in app/data/founder.ts)
            'sections'   => collect($f['sections'] ?? [])->map(fn ($s) => [
                'title'      => $s['title'] ?? '',
                'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', (string) ($s['body'] ?? ''))))),
            ])->values()->all(),
        ];
    }

    public static function seo($m): array
    {
        return [
            'metaTitle'       => $m->meta_title,
            'metaKeywords'    => $m->meta_keywords,
            'metaDescription' => $m->meta_description,
        ];
    }
}
