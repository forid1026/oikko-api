<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Fund;
use App\Models\GalleryItem;
use App\Models\ImpactTier;
use App\Models\JoinType;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\PaymentMethod;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Slider;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Starting content, copied from the Nuxt site (oikko-nuxt: app/data/*.ts, content/projects, content/blog).
 * Safe to run again: a table that already has rows is skipped, so admin edits are never overwritten.
 */
class OikkoContentSeeder extends Seeder
{
    private string $data = __DIR__ . '/data';

    public function run(): void
    {
        $this->categories();
        $cat = ProjectCategory::pluck('id', 'key');

        $this->once(Slider::class, fn () => $this->sliders($cat));
        $this->once(Project::class, fn () => $this->projects($cat));
        $this->once(Fund::class, fn () => $this->funds($cat));
        $this->once(GalleryItem::class, fn () => $this->gallery($cat));
        $this->once(TeamMember::class, fn () => $this->team());
        $this->once(Milestone::class, fn () => $this->milestones());
        $this->once(JoinType::class, fn () => $this->joinTypes());
        $this->once(PaymentMethod::class, fn () => $this->paymentMethods());
        $this->once(ImpactTier::class, fn () => $this->impactTiers());
        $this->once(Blog::class, fn () => $this->blog());
        $this->once(Page::class, fn () => $this->pages());
    }

    private function once(string $model, \Closure $seed): void
    {
        if ($model::query()->exists()) {
            $this->command?->line("  skip " . class_basename($model) . ' (already has data)');

            return;
        }
        $seed();
    }

    private function categories(): void
    {
        $rows = [
            ['education', 'শিক্ষা', 'blue', 'book'],
            ['food', 'খাদ্য', 'orange', 'food'],
            ['clothing', 'বস্ত্র', 'sky', 'shirt'],
            ['disaster', 'দুর্যোগ', 'pink', 'alert'],
            ['environment', 'পরিবেশ', 'green', 'leaf'],
            ['selfreliance', 'স্বাবলম্বন', 'selfreliance', 'home'],
        ];
        foreach ($rows as $i => [$key, $label, $color, $icon]) {
            ProjectCategory::firstOrCreate(['key' => $key], ['label' => $label, 'color' => $color, 'icon' => $icon, 'sort_order' => $i + 1]);
        }
    }

    private function sliders($cat): void
    {
        $rows = [
            ['education', 'ঐক্য, মানবতার পাশে', 'একটি অলাভজনক স্বেচ্ছাসেবী সংগঠন। ২০১৫ সাল থেকে আমরা শিক্ষা, খাদ্য, বস্ত্র, দুর্যোগ সহায়তা ও স্বাবলম্বনের কাজে সুবিধাবঞ্চিত মানুষের পাশে আছি।', '/about', 'ঐক্যের স্বেচ্ছাসেবীদের ছবি'],
            ['food', 'ঈদের দিনে কারও ঘর যেন খালি না থাকে', 'প্রতি ঈদে আমরা অসহায় পরিবারের ঘরে খাবার পৌঁছে দিই।', '/projects/eid-food-distribution', 'ঈদে খাবার বিতরণের ছবি'],
            ['education', 'অভাবে যেন কারও পড়া থেমে না যায়', 'গরিব শিক্ষার্থীদের পাশে আছি বৃত্তি ও শিক্ষাসামগ্রী নিয়ে।', '/projects/student-scholarship', 'শিক্ষার্থী বৃত্তির ছবি'],
            ['disaster', 'দুর্যোগে সবার আগে পাশে', 'বন্যায় ক্ষতিগ্রস্ত পরিবারের কাছে খাবার, পানি ও জরুরি সামগ্রী নিয়ে।', '/projects/flood-relief', 'বন্যার্তদের সহায়তার ছবি'],
            ['environment', 'জন্মদিনে একটি গাছ, আগামীর জন্য একটু ছায়া', 'জন্মদিনের আনন্দকে আমরা জুড়ে দিই একটি চারার সাথে।', '/projects/birthday-tree-planting', 'বৃক্ষরোপণের ছবি'],
            ['selfreliance', 'নিজের পায়ে দাঁড়ানোর স্বপ্ন', 'আমাদের লক্ষ্য, মানুষকে আর কারও কাছে হাত পাততে না হওয়া।', '/projects/self-reliance-project', 'স্বাবলম্বী প্রকল্পের ছবি'],
        ];
        foreach ($rows as $i => [$c, $title, $text, $href, $alt]) {
            Slider::create(['project_category_id' => $cat[$c] ?? null, 'title' => $title, 'text' => $text, 'button_url' => $href, 'image_alt' => $alt, 'sort_order' => $i + 1, 'is_active' => true]);
        }
    }

    private function projects($cat): void
    {
        foreach (File::files("{$this->data}/projects") as $file) {
            [$fm, $body] = $this->frontmatter($file->getContents());
            Project::create([
                'project_category_id' => $cat[$fm['category'] ?? ''] ?? null,
                'title'         => $fm['title'],
                'slug'          => $fm['slug'] ?? $file->getFilenameWithoutExtension(),
                'status'        => $fm['status'] ?? 'ongoing',
                'date'          => $fm['date'] ?? null,
                'location'      => $fm['location'] ?? null,
                'beneficiaries' => $fm['beneficiaries'] ?? null,
                'summary'       => $fm['summary'] ?? null,
                'goal'          => $fm['goal'] ?? null,
                'outcomes'      => $fm['outcomes'] ?? [],
                'team'          => $fm['team'] ?? [],
                'gallery'       => [],
                'content'       => Str::markdown($body),
                'sort_order'    => (int) ($fm['order'] ?? 0),
                'is_featured'   => ($fm['featured'] ?? 'false') === 'true',
                'is_published'  => true,
                'meta_title'    => $fm['title'],
                'meta_description' => $fm['summary'] ?? null,
            ]);
        }
    }

    private function funds($cat): void
    {
        $rows = [
            ['general', 'সাধারণ তহবিল', null, 'যে কাজে যখন বেশি প্রয়োজন, সেখানেই এই তহবিলের টাকা ব্যবহার হয়।'],
            ['education', 'শিক্ষা তহবিল', 'education', 'গরিব শিক্ষার্থীদের বৃত্তি ও শিক্ষাসামগ্রী, যেন অভাবে পড়া থেমে না যায়।'],
            ['food', 'খাদ্য সহায়তা তহবিল', 'food', 'ঈদে ও প্রয়োজনের সময় অসহায় পরিবারের ঘরে খাবার পৌঁছে দিতে।'],
            ['winter', 'শীতবস্ত্র তহবিল', 'clothing', 'উত্তরের জনপদে শীতার্ত মানুষের হাতে গরম কাপড় তুলে দিতে।'],
            ['disaster', 'দুর্যোগ সহায়তা তহবিল', 'disaster', 'বন্যা ও অন্য দুর্যোগে খাবার, বিশুদ্ধ পানি ও জরুরি সামগ্রী পৌঁছাতে।'],
            ['self-reliance', 'স্বাবলম্বী তহবিল', 'selfreliance', 'পরিবারকে নিজের আয়ের পথ গড়ে নিতে সহায়তা করতে।'],
        ];
        foreach ($rows as $i => [$slug, $title, $c, $summary]) {
            Fund::create(['slug' => $slug, 'title' => $title, 'project_category_id' => $c ? ($cat[$c] ?? null) : null, 'summary' => $summary, 'sort_order' => $i + 1, 'is_active' => true]);
        }
    }

    /** The Nuxt site only had coloured placeholders (no photos yet), so the gallery starts empty. */
    private function gallery($cat): void
    {
        $this->command?->line('  gallery: no real photos in the Nuxt site yet, add them in Admin > Gallery');
    }

    private function team(): void
    {
        $rows = [
            ['হাবিবুর রহমান হেমু', 'Habibur Rahman Hemu', 'প্রতিষ্ঠাতা', 'founder', 0, 'hemu.jpg', '58% 20%', null],
            ['হারুন-অর-রশিদ', 'Harun ur Rashid', 'সভাপতি', 'executive', 1, 'harun.jpg', '52% 20%', null],
            ['এম. এ. হান্নান', 'M.A Hannan', 'সহ-সভাপতি', 'executive', 2, 'hannan.jpg', '58% 18%', 1.35],
            ['জ্যোতি', 'Joty', 'সহ-সভাপতি', 'executive', 3, null, null, null],
            ['ফারজানা আরজু', 'Farjana Arju', 'সদস্য', 'member', 4, null, null, null],
            ['শেখ ফরিদ', 'Sheikh Farid', 'সদস্য', 'member', 5, 'farid.jpg', null, null],
            ['রাজিউল ইসলাম রাজু', 'Rajiul Islam', 'সদস্য', 'member', 6, 'raju.webp', null, null],
        ];
        foreach ($rows as [$name, $en, $role, $group, $order, $photo, $focus, $zoom]) {
            TeamMember::create([
                'name' => $name, 'name_en' => $en, 'role' => $role, 'group' => $group, 'sort_order' => $order,
                'photo' => $photo ? $this->image("team/{$photo}") : null, 'focus' => $focus, 'zoom' => $zoom, 'is_active' => true,
            ]);
        }

        // The founder page uses the same photo
        if ($path = TeamMember::where('group', 'founder')->value('photo')) {
            \App\Models\Setting::put('founder', ['photo' => $path]);
        }
    }

    /** All placeholders in the Nuxt site; added hidden so the admin can fill them in. */
    private function milestones(): void
    {
        $rows = [['যাত্রা শুরু', 'blue'], ['প্রথম ঈদ বিতরণ', 'orange'], ['প্রথম বৃত্তি', 'green'], ['১০০০তম উপকারভোগী', 'sky'], ['বন্যায় প্রথম সাড়া', 'pink'], ['স্বাবলম্বী প্রকল্প শুরু', 'green']];
        foreach ($rows as $i => [$title, $color]) {
            Milestone::create(['year' => '[বছর]', 'title' => $title, 'text' => '[১–২ লাইনে লিখুন]', 'color' => $color, 'sort_order' => $i + 1, 'is_active' => false]);
        }
    }

    private function joinTypes(): void
    {
        $rows = [
            ['regular-donor', 'নিয়মিত দাতা', 'প্রতি মাসে বা নির্দিষ্ট সময় পরপর নিজের সাধ্যমতো দান করতে চান।', 'heart', 'blue'],
            ['volunteer', 'স্বেচ্ছাসেবী', 'সময় ও শ্রম দিয়ে মাঠের কাজে অংশ নিতে চান।', 'users', 'orange'],
            ['promoter', 'প্রচার সহযোগী', 'লেখা, ছবি, ডিজাইন বা শেয়ারের মাধ্যমে কাজের কথা ছড়িয়ে দিতে চান।', 'megaphone', 'pink'],
        ];
        foreach ($rows as $i => [$key, $title, $text, $icon, $tone]) {
            JoinType::create(compact('key', 'title', 'text', 'icon', 'tone') + ['sort_order' => $i + 1, 'is_active' => true]);
        }
    }

    private function paymentMethods(): void
    {
        $rows = [['bkash', 'bKash', 'pink'], ['nagad', 'Nagad', 'orange'], ['rocket', 'Rocket', 'blue']];
        foreach ($rows as $i => [$key, $name, $tone]) {
            PaymentMethod::create([
                'key' => $key, 'name' => $name, 'number' => '০১৭৩৮-৭৩৩৭৪৫', 'copy_value' => '01738733745',
                'account_type' => null, 'tone' => $tone, 'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }
    }

    /** Placeholders in the Nuxt site; added hidden until the real amounts are filled in. */
    private function impactTiers(): void
    {
        foreach (['একটি পরিবারের খাবার', 'একজন শিক্ষার্থীর বই-খাতা', 'একটি শীতবস্ত্র', 'স্বাবলম্বী প্রকল্পে অংশ'] as $i => $title) {
            ImpactTier::create(['amount' => '[টাকার অঙ্ক]', 'title' => $title, 'description' => '[এই অঙ্কে ঠিক কী করা যায়, এক-দুই লাইনে লিখুন]', 'sort_order' => $i + 1, 'is_active' => false]);
        }
    }

    private function blog(): void
    {
        foreach (File::files("{$this->data}/blog") as $file) {
            [$fm, $body] = $this->frontmatter($file->getContents());
            $topic = trim((string) ($fm['topic'] ?? ''));
            $cat   = $topic !== '' ? BlogCategory::firstOrCreate(['name' => $topic], ['slug' => Str::slug($topic) ?: 'topic-' . (BlogCategory::max('id') + 1)]) : null;

            Blog::create([
                'blog_category_id' => $cat?->id,
                'title'            => $fm['title'],
                'slug'             => $file->getFilenameWithoutExtension(),
                'excerpt'          => $fm['summary'] ?? null,
                'content'          => Str::markdown($body),
                'is_published'     => true,
                'published_at'     => $fm['publishedAt'] ?? now(),
                'meta_title'       => $fm['title'],
                'meta_description' => $fm['summary'] ?? null,
            ]);
        }
    }

    /** /privacy and /terms are written in Vue on the Nuxt site; these pages let the admin take them over later. */
    private function pages(): void
    {
        Page::create(['title' => 'গোপনীয়তা নীতি', 'slug' => 'privacy', 'content' => '<p>[গোপনীয়তা নীতি এখানে লিখুন]</p>', 'is_active' => false]);
        Page::create(['title' => 'ব্যবহারের শর্ত', 'slug' => 'terms', 'content' => '<p>[ব্যবহারের শর্ত এখানে লিখুন]</p>', 'is_active' => false]);
    }

    /** Copies a bundled image to the public disk and returns its storage path. */
    private function image(string $relative): ?string
    {
        $src = "{$this->data}/images/{$relative}";
        if (! is_file($src)) {
            return null;
        }
        Storage::disk('public')->put($relative, file_get_contents($src));

        return $relative;
    }

    /**
     * Reads the small YAML subset used by the .md files: "key: value", "key: \"quoted\"", "key: []" and "- item" lists.
     * Returns [frontmatter array, markdown body].
     */
    private function frontmatter(string $text): array
    {
        // "u" everywhere: without it \R and \s match bytes inside Bangla letters (0x85, 0xA0) and cut them in half.
        if (! preg_match('/\A---\R(.*?)\R---\R?(.*)\z/su', $text, $m)) {
            return [[], $text];
        }

        $out = [];
        $key = null;
        foreach (preg_split('/\R/u', $m[1]) as $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }
            if (preg_match('/^\s+-\s*(.*)$/u', $line, $li) && $key) {
                $out[$key][] = $this->scalar($li[1]);
                continue;
            }
            if (preg_match('/^([A-Za-z_]+):\s*(.*)$/u', $line, $kv)) {
                $key       = $kv[1];
                $out[$key] = $kv[2] === '' || $kv[2] === '[]' ? [] : $this->scalar($kv[2]);
            }
        }

        return [$out, trim($m[2])];
    }

    private function scalar(string $v): string
    {
        $v = trim($v);
        if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
            $v = substr($v, 1, -1);
        }

        return $v;
    }
}
