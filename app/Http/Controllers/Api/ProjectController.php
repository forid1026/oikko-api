<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\ApiPresenter as P;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * GET /v1/projects  (all published projects in order; the list is small, so no pagination)
     * Optional: ?category=education  ?status=ongoing|completed  ?featured=1  ?year=2024
     */
    public function index(Request $request): JsonResponse
    {
        $items = Project::published()->with('category')
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('key', $request->query('category'))))
            ->when(in_array($request->query('status'), ['ongoing', 'completed'], true), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->ordered()->get();

        if ($request->filled('year')) {
            $items = $items->filter(fn ($p) => $p->year() === (int) $request->query('year'));
        }

        return response()->json(['data' => $items->values()->map(fn ($p) => P::projectItem($p))]);
    }

    /** GET /v1/projects/{slug}: full project with previous / next links */
    public function show(string $slug): JsonResponse
    {
        $list  = Project::published()->ordered()->get(['id', 'title', 'slug']);
        $index = $list->search(fn ($p) => $p->slug === $slug);
        abort_if($index === false, 404);

        $project = Project::with('category')->findOrFail($list[$index]->id);

        return response()->json(['data' => P::project($project, $list[$index - 1] ?? null, $list[$index + 1] ?? null)]);
    }
}
