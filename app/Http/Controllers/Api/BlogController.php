<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Support\ApiPresenter as P;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    /**
     * GET /v1/blogs: published posts, newest first.
     * Optional: ?topic=slug  ?search=text  ?per_page=9 (max 50, 0 = all)  ?page=2
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        // % and _ are searched as normal characters (escaped with "!").
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';

        $query = Blog::query()->with('category')->published()
            ->when($request->filled('topic'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->query('topic'))))
            ->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->whereRaw("title like ? escape '!'", [$like])->orWhereRaw("excerpt like ? escape '!'", [$like])))
            ->orderByDesc('published_at')->orderByDesc('id');

        $perPage = (int) $request->query('per_page', 0);
        if ($perPage <= 0) {
            return response()->json(['data' => $query->get()->map(fn ($b) => P::post($b))]);
        }

        $page = $query->paginate(min($perPage, 50));

        return response()->json([
            'data' => collect($page->items())->map(fn ($b) => P::post($b)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    /** GET /v1/blogs/{slug} */
    public function show(string $slug): JsonResponse
    {
        $post = Blog::with(['category', 'schemas'])->published()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => P::post($post, true)]);
    }

    /** GET /v1/blog-topics */
    public function topics(): JsonResponse
    {
        return response()->json(['data' => BlogCategory::withCount(['blogs' => fn ($q) => $q->published()])->orderBy('name')->get()
            ->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'posts' => $c->blogs_count])]);
    }
}
