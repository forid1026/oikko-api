<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\FormFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Shared admin CRUD for the website's lists (projects, funds, team ...).
 * A module only describes itself: model, fields (form), columns (table). The views are admin/resource/*.
 *
 * Routes (see routes/web.php, Route::adminResource): index, create, store, edit, update, destroy,
 * plus toggle (the on/off switch), bulk (show / hide / delete) and reorder (drag and drop).
 */
abstract class ResourceController extends Controller
{
    /** Eloquent model class */
    abstract protected function model(): string;

    /** Route name part, e.g. "projects" -> admin.projects.index */
    abstract protected function route(): string;

    /** [singular, plural] e.g. ['project', 'Projects'] */
    abstract protected function labels(): array;

    /** Form fields (see App\Support\FormFields). */
    abstract protected function fields(?Model $item): array;

    /**
     * Table columns: ['label' => ..., 'type' => 'image|title|text|badge|dot', 'value' => fn ($m) => ..., 'sub' => fn ($m) => ...]
     */
    abstract protected function columns(): array;

    protected function icon(): string
    {
        return 'list';
    }

    /** Columns searched by the search box. */
    protected function searchable(): array
    {
        return ['title'];
    }

    /** The on/off column (null = none). */
    protected function toggleField(): ?string
    {
        return 'is_active';
    }

    /** Labels for the on/off states: [on, off] */
    protected function toggleLabels(): array
    {
        return ['Live', 'Hidden'];
    }

    /** True when the list has a sort_order column (drag to reorder). */
    protected function sortable(): bool
    {
        return true;
    }

    /** Slug column and the column it is made from, or null. */
    protected function slug(): ?array
    {
        return null;
    }

    /** Relations to eager load for the table. */
    protected function with(): array
    {
        return [];
    }

    /** Extra filter dropdowns: [param => ['label' => ..., 'options' => [value => label], 'apply' => fn (Builder $q, $value)]] */
    protected function filters(): array
    {
        return [];
    }

    /** Last chance to change the data before saving. */
    protected function prepare(array $data, ?Model $item, Request $request): array
    {
        return $data;
    }

    /** Image columns that must be deleted with the row. */
    protected function files(Model $item): array
    {
        return collect($this->fields($item))
            ->flatMap(fn ($f) => match ($f['type']) {
                'image'   => [$item->{$f['name']}],
                'gallery' => (array) $item->{$f['name']},
                default   => [],
            })
            ->filter()->values()->all();
    }

    /** What the delete confirm says. */
    protected function title(Model $item): string
    {
        return (string) ($item->title ?? $item->name ?? ('#' . $item->getKey()));
    }

    // ------------------------------------------------------------------

    public function index(Request $request)
    {
        $search  = trim((string) $request->query('search', ''));
        $status  = $request->query('status');
        $toggle  = $this->toggleField();
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100]) ? (int) $request->query('per_page') : 25;
        $filters = $this->filters();

        $query = $this->query()
            ->with($this->with())
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                foreach ($this->searchable() as $col) {
                    $w->orWhere($col, 'like', '%' . $search . '%');
                }
            }))
            ->when($toggle && $status === 'on', fn ($q) => $q->where($toggle, true))
            ->when($toggle && $status === 'off', fn ($q) => $q->where($toggle, false));

        foreach ($filters as $param => $filter) {
            $v = $request->query($param);
            if ($v !== null && $v !== '') {
                $filter['apply']($query, $v);
            }
        }

        $query = $this->sortable() ? $query->orderBy('sort_order')->orderBy('id') : $query->latest('id');

        $items  = $query->paginate($perPage)->withQueryString();
        $counts = ['all' => $this->query()->count()];
        if ($toggle) {
            $counts['on']  = $this->query()->where($toggle, true)->count();
            $counts['off'] = $this->query()->where($toggle, false)->count();
        }

        $canReorder = $this->sortable() && $search === '' && ! $status
            && ! collect($filters)->keys()->contains(fn ($p) => $request->filled($p));

        return view('admin.resource.index', [
            'items'      => $items,
            'counts'     => $counts,
            'perPage'    => $perPage,
            'canReorder' => $canReorder,
            'columns'    => $this->columns(),
            'filters'    => $filters,
            'toggle'     => $toggle,
            'toggleLbl'  => $this->toggleLabels(),
            'r'          => $this->route(),
            'labels'     => $this->labels(),
            'icon'       => $this->icon(),
            'titleOf'    => fn ($m) => $this->title($m),
        ]);
    }

    public function create()
    {
        $item = $this->newItem();

        return $this->form($item);
    }

    public function store(Request $request): RedirectResponse
    {
        $fields = $this->fields(null);
        $request->validate($this->rules($fields, null), [], FormFields::attributes($fields));

        $data = FormFields::data($fields, $request, [], $this->route());
        $data = $this->withSlug($data, null);
        if ($this->sortable() && ($data['sort_order'] ?? null) === null) {
            $data['sort_order'] = (int) $this->query()->max('sort_order') + 1;
        }

        $item = $this->model()::create($this->prepare($data, null, $request));

        $to = $request->boolean('create_another')
            ? route("admin.{$this->route()}.create")
            : route("admin.{$this->route()}.index");

        return redirect($to)->with('success', ucfirst($this->labels()[0]) . ' “' . Str::limit($this->title($item), 40) . '” created.');
    }

    public function edit(string $id)
    {
        return $this->form($this->find($id));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $item   = $this->find($id);
        $fields = $this->fields($item);
        $request->validate($this->rules($fields, $item), [], FormFields::attributes($fields));

        $data = FormFields::data($fields, $request, $item->attributesToArray() + $item->getAttributes(), $this->route());
        $data = $this->withSlug($data, $item);
        if ($this->sortable() && array_key_exists('sort_order', $data) && $data['sort_order'] === null) {
            $data['sort_order'] = $item->sort_order;
        }

        $item->update($this->prepare($data, $item, $request));

        return redirect()->route("admin.{$this->route()}.index")->with('success', 'Changes saved.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $item = $this->find($id);
        $this->deleteItem($item);

        return redirect()->route("admin.{$this->route()}.index")->with('success', ucfirst($this->labels()[0]) . ' deleted.');
    }

    public function toggle(string $id): RedirectResponse
    {
        $col  = $this->toggleField() ?? abort(404);
        $item = $this->find($id);
        $item->update([$col => ! $item->{$col}]);

        [$on, $off] = $this->toggleLabels();

        return back()->with('success', '“' . Str::limit($this->title($item), 40) . '” is now ' . strtolower($item->{$col} ? $on : $off) . '.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in($this->toggleField() ? ['delete', 'activate', 'deactivate'] : ['delete'])],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        $query = $this->query()->whereIn('id', $data['ids']);

        if ($data['action'] === 'delete') {
            $items = $query->get();
            $items->each(fn ($m) => $this->deleteItem($m));

            return back()->with('success', $items->count() . ' item(s) deleted.');
        }

        $n = $query->update([$this->toggleField() => $data['action'] === 'activate']);

        return back()->with('success', "{$n} item(s) updated.");
    }

    /** Drag & drop order (AJAX, same as the reference sliders) */
    public function reorder(Request $request): JsonResponse
    {
        abort_unless($this->sortable(), 404);
        $table = (new ($this->model()))->getTable();

        $ids = $request->validate([
            'ids'   => ['required', 'array'],
            'ids.*' => ['integer', 'distinct', "exists:{$table},id"],
        ])['ids'];

        DB::transaction(function () use ($ids) {
            // Keep the positions this page already had, so other pages are not disturbed.
            $slots = $this->query()->whereIn('id', $ids)->orderBy('sort_order')->pluck('sort_order')->all();
            if (count(array_unique($slots)) !== count($slots)) {
                $base  = (int) min($slots);
                $slots = array_map(fn ($i) => $base + $i, array_keys($ids));
            }
            foreach ($ids as $i => $id) {
                $this->query()->whereKey($id)->update(['sort_order' => $slots[$i]]);
            }
        });

        return response()->json(['success' => true]);
    }

    // ------------------------------------------------------------------

    protected function query(): Builder
    {
        return $this->model()::query();
    }

    protected function newItem(): Model
    {
        $m = new ($this->model())();
        if ($t = $this->toggleField()) {
            $m->{$t} = true;
        }

        return $m;
    }

    protected function find(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    protected function form(Model $item)
    {
        $values = $item->exists ? $item->attributesToArray() : [];
        foreach ($item->getAttributes() as $k => $v) {
            $values[$k] ??= $v;
        }
        if (! $item->exists && ($t = $this->toggleField())) {
            $values[$t] = true;
        }

        return view('admin.resource.form', [
            'item'   => $item,
            'fields' => $this->fields($item),
            'values' => $values,
            'r'      => $this->route(),
            'labels' => $this->labels(),
            'title'  => $item->exists ? $this->title($item) : null,
            'meta'   => $item->exists ? [
                'Created'      => $item->created_at?->format('j M Y, g:i A'),
                'Last updated' => $item->updated_at?->diffForHumans(),
            ] : [],
        ]);
    }

    protected function rules(array $fields, ?Model $item): array
    {
        $rules = FormFields::rules($fields);

        if ($slug = $this->slug()) {
            $table          = (new ($this->model()))->getTable();
            $rules[$slug[0]][] = Rule::unique($table, $slug[0])->ignore($item?->getKey());
        }

        return $rules;
    }

    /** Empty slug -> made from the title; -2, -3 ... added on duplicates. Bangla titles fall back to "item-<time>". */
    protected function withSlug(array $data, ?Model $item): array
    {
        if (! $slug = $this->slug()) {
            return $data;
        }
        [$col, $from] = $slug;

        $base = Str::slug((string) ($data[$col] ?? '')) ?: Str::slug((string) ($data[$from] ?? ''));
        if ($base === '') {
            $base = $item?->{$col} ?: Str::singular($this->route()) . '-' . now()->format('ymdHis');
        }

        $candidate = $base;
        $i         = 2;
        while ($this->query()->where($col, $candidate)->when($item, fn ($q) => $q->whereKeyNot($item->getKey()))->exists()) {
            $candidate = $base . '-' . $i++;
        }
        $data[$col] = $candidate;

        return $data;
    }

    protected function deleteItem(Model $item): void
    {
        foreach ($this->files($item) as $path) {
            FormFields::delete($path);
        }
        $item->delete();
    }
}
