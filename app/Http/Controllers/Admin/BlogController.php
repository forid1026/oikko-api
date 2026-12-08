<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogRequest;
use App\Models\Blog;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search   = trim((string) $request->query('search', ''));
        $status   = $request->query('status');
        $category = $request->query('category');
        $perPage  = in_array((int) $request->query('per_page'), [10, 25, 50]) ? (int) $request->query('per_page') : 10;

        $blogs = Blog::query()
            ->with('category')
            ->when($search !== '', fn($q) => $q->where(fn($w) => $w
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")))
            ->when($category, fn($q) => $q->where('blog_category_id', $category))
            ->when($status === 'published', fn($q) => $q->where('is_published', true))
            ->when($status === 'draft', fn($q) => $q->where('is_published', false))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $counts = [
            'all'       => Blog::count(),
            'published' => Blog::where('is_published', true)->count(),
            'draft'     => Blog::where('is_published', false)->count(),
        ];

        $categories = BlogCategory::orderBy('name')->get(['id', 'name']);

        return view('admin.blogs.index', compact('blogs', 'counts', 'categories', 'perPage'));
    }

    public function create()
    {
        return view('admin.blogs.create', [
            'blog'       => new Blog(['is_published' => true]),
            'categories' => BlogCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(BlogRequest $request): RedirectResponse
    {
        $data         = $this->payload($request);
        $data['slug'] = $this->makeSlug($data['slug'] ?? null, $data['title'] ?? null);

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('blogs', 'public');
        }

        $blog = Blog::create($data);
        $this->syncSchemas($blog, $request);

        $to = $request->boolean('create_another')
            ? route('admin.blogs.create')
            : route('admin.blogs.index');

        return redirect($to)->with('success', 'Post created.');
    }

    public function edit(Blog $blog)
    {
        return view('admin.blogs.edit', [
            'blog'       => $blog->load('schemas'),
            'categories' => BlogCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(BlogRequest $request, Blog $blog): RedirectResponse
    {
        $data         = $this->payload($request, $blog);
        $data['slug'] = $this->makeSlug($data['slug'] ?? null, $data['title'] ?? null, $blog->id);

        if ($request->hasFile('featured_image')) {
            if ($blog->featured_image) {
                Storage::disk('public')->delete($blog->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')->store('blogs', 'public');
        }

        $blog->update($data);
        $this->syncSchemas($blog, $request);

        return redirect()->route('admin.blogs.index')->with('success', 'Post updated.');
    }

    public function destroy(Blog $blog): RedirectResponse
    {
        if ($blog->featured_image) {
            Storage::disk('public')->delete($blog->featured_image);
        }
        $blog->delete();

        return redirect()->route('admin.blogs.index')->with('success', 'Post deleted.');
    }

    public function toggle(Blog $blog): RedirectResponse
    {
        $publish = ! $blog->is_published;

        $blog->update([
            'is_published' => $publish,
            'published_at' => $publish ? ($blog->published_at ?? now()) : $blog->published_at,
        ]);

        return back()->with('success', $publish ? 'Post is now published.' : 'Post moved to drafts.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:delete,activate,deactivate'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        $query = Blog::whereIn('id', $data['ids']);

        if ($data['action'] === 'activate') {
            (clone $query)->whereNull('published_at')->update(['published_at' => now()]);
            $n = $query->update(['is_published' => true]);

            return back()->with('success', "{$n} post(s) published.");
        }

        if ($data['action'] === 'deactivate') {
            $n = $query->update(['is_published' => false]);

            return back()->with('success', "{$n} post(s) moved to drafts.");
        }

        $items = $query->get();
        foreach ($items as $item) {
            if ($item->featured_image) {
                Storage::disk('public')->delete($item->featured_image);
            }
            $item->delete();
        }

        return back()->with('success', "{$items->count()} post(s) deleted.");
    }

    /** Cleans the validated input and sets the publish date. */
    private function payload(BlogRequest $request, ?Blog $blog = null): array
    {
        $data = $request->safe()->except(['featured_image', 'create_another', 'schemas']);

        $data['is_published'] = $request->boolean('is_published');

        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = $blog?->published_at ?? now();
        }

        if (empty($data['published_at'])) {
            $data['published_at'] = null;
        }

        return $data;
    }

    /** Replaces the post's schema blocks with the non-empty ones from the form. */
    private function syncSchemas(Blog $blog, BlogRequest $request): void
    {
        $blocks = collect($request->input('schemas', []))
            ->map(fn($v) => trim((string) $v))
            ->filter()
            ->values();

        $blog->schemas()->delete();
        foreach ($blocks as $i => $markup) {
            $blog->schemas()->create(['schema_markup' => $markup, 'sort_order' => $i]);
        }
    }

    /** Builds the slug from the title when empty; appends -2, -3 ... on duplicates. */
    private function makeSlug(?string $slug, ?string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?: (string) $title) ?: 'post';
        $slug = $base;
        $i    = 2;

        while (Blog::where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
