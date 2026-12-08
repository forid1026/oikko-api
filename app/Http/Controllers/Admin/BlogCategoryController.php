<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogCategoryRequest;
use App\Models\BlogCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search  = trim((string) $request->query('search', ''));
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50]) ? (int) $request->query('per_page') : 10;

        $categories = BlogCategory::query()
            ->withCount('blogs')
            ->when($search !== '', fn($q) => $q->where(fn($w) => $w
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $total = BlogCategory::count();

        return view('admin.blog-categories.index', compact('categories', 'total', 'perPage'));
    }

    public function create()
    {
        return view('admin.blog-categories.create', ['category' => new BlogCategory()]);
    }

    public function store(BlogCategoryRequest $request): RedirectResponse
    {
        $data         = $request->safe()->except(['image', 'create_another']);
        $data['slug'] = $this->makeSlug($data['slug'] ?? null, $data['name'] ?? null);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('blog-categories', 'public');
        }

        BlogCategory::create($data);

        $to = $request->boolean('create_another')
            ? route('admin.blog-categories.create')
            : route('admin.blog-categories.index');

        return redirect($to)->with('success', 'Category created.');
    }

    public function edit(BlogCategory $blog_category)
    {
        return view('admin.blog-categories.edit', ['category' => $blog_category]);
    }

    public function update(BlogCategoryRequest $request, BlogCategory $blog_category): RedirectResponse
    {
        $data         = $request->safe()->except(['image', 'create_another']);
        $data['slug'] = $this->makeSlug($data['slug'] ?? null, $data['name'] ?? null, $blog_category->id);

        if ($request->hasFile('image')) {
            if ($blog_category->image) {
                Storage::disk('public')->delete($blog_category->image);
            }
            $data['image'] = $request->file('image')->store('blog-categories', 'public');
        }

        $blog_category->update($data);

        return redirect()->route('admin.blog-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(BlogCategory $blog_category): RedirectResponse
    {
        if ($blog_category->blogs()->exists()) {
            return back()->with('error', 'This category still has posts. Move or delete them first.');
        }

        if ($blog_category->image) {
            Storage::disk('public')->delete($blog_category->image);
        }
        $blog_category->delete();

        return redirect()->route('admin.blog-categories.index')->with('success', 'Category deleted.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:delete'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        $items   = BlogCategory::whereIn('id', $data['ids'])->withCount('blogs')->get();
        $deleted = 0;
        $skipped = 0;

        foreach ($items as $item) {
            if ($item->blogs_count > 0) {
                $skipped++;
                continue;
            }
            if ($item->image) {
                Storage::disk('public')->delete($item->image);
            }
            $item->delete();
            $deleted++;
        }

        $message = "{$deleted} category" . ($deleted === 1 ? 'y' : 'ies') . ' deleted.';
        if ($skipped) {
            $message .= " {$skipped} skipped because they still have posts.";
        }

        return back()->with($deleted ? 'success' : 'error', $message);
    }

    /** Builds the slug from the name when empty; appends -2, -3 ... on duplicates. */
    private function makeSlug(?string $slug, ?string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($slug ?: (string) $name) ?: 'category';
        $slug = $base;
        $i    = 2;

        while (BlogCategory::where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
