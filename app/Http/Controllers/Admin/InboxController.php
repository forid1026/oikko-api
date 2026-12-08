<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Forms sent from the website: list with status tabs and search, detail page with status + private note.
 * Routes: index, show, update, destroy, bulk, export (CSV).
 */
abstract class InboxController extends Controller
{
    abstract protected function model(): string;

    abstract protected function route(): string;

    /** [singular, plural] */
    abstract protected function labels(): array;

    /** Table: [label => fn ($m) => value]. The first one is shown bold. */
    abstract protected function columns(): array;

    /** Detail page: [label => fn ($m) => value] */
    abstract protected function details(): array;

    protected function searchable(): array
    {
        return ['name', 'contact'];
    }

    protected function icon(): string
    {
        return 'inbox';
    }

    /** Status shown highlighted (needs attention). */
    protected function newStatus(): string
    {
        return $this->model()::STATUSES[0];
    }

    /** Hook when the status changes. */
    protected function statusChanged(Model $item, string $status): array
    {
        return [];
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $q      = trim((string) $request->query('search', ''));

        $items = $this->filtered($status, $q)->latest('id')->paginate(25)->withQueryString();

        $counts = $this->model()::query()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        return view('admin.inbox.index', [
            'items'    => $items,
            'counts'   => $counts,
            'total'    => $counts->sum(),
            'statuses' => $this->model()::STATUSES,
            'columns'  => $this->columns(),
            'r'        => $this->route(),
            'labels'   => $this->labels(),
            'icon'     => $this->icon(),
            'fresh'    => $this->newStatus(),
        ]);
    }

    public function show(string $id)
    {
        return view('admin.inbox.show', [
            'item'     => $this->model()::findOrFail($id),
            'details'  => $this->details(),
            'statuses' => $this->model()::STATUSES,
            'r'        => $this->route(),
            'labels'   => $this->labels(),
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $item = $this->model()::findOrFail($id);
        $data = $request->validate([
            'status'     => ['required', Rule::in($this->model()::STATUSES)],
            'admin_note' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['status'] !== $item->status) {
            $data += $this->statusChanged($item, $data['status']);
        }
        $item->update($data);

        return redirect()->route("admin.{$this->route()}.show", $item->id)->with('success', 'Saved.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $this->model()::findOrFail($id)->delete();

        return redirect()->route("admin.{$this->route()}.index")->with('success', ucfirst($this->labels()[0]) . ' deleted.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_merge(['delete'], array_map(fn ($s) => "status:$s", $this->model()::STATUSES)))],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['integer'],
        ]);

        $query = $this->model()::whereIn('id', $data['ids']);

        if ($data['action'] === 'delete') {
            $n = $query->delete();

            return back()->with('success', "{$n} item(s) deleted.");
        }

        $status = substr($data['action'], 7);
        $n      = 0;
        foreach ($query->get() as $item) {
            if ($item->status !== $status) {
                $item->update(['status' => $status] + $this->statusChanged($item, $status));
                $n++;
            }
        }

        return back()->with('success', "{$n} item(s) marked as {$status}.");
    }

    /** CSV download of the current filter (opens in Excel; UTF-8 BOM keeps Bangla readable). */
    public function export(Request $request)
    {
        $query   = $this->filtered($request->query('status'), trim((string) $request->query('search', '')))->latest('id');
        $details = $this->details();
        $name    = $this->route() . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($query, $details) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['ID'], array_keys($details), ['Status', 'Note', 'Received']));
            $query->chunk(500, function ($rows) use ($out, $details) {
                foreach ($rows as $m) {
                    $cells = array_map(fn ($fn) => $this->csvSafe((string) $fn($m)), array_values($details));
                    fputcsv($out, array_merge([$m->id], $cells, [$m->status, $this->csvSafe((string) $m->admin_note), $m->created_at?->format('Y-m-d H:i')]));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(?string $status, string $q)
    {
        return $this->model()::query()
            ->when($status && in_array($status, $this->model()::STATUSES, true), fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(function ($s) use ($q) {
                foreach ($this->searchable() as $col) {
                    $s->orWhere($col, 'like', '%' . $q . '%');
                }
            }));
    }

    /** Stops spreadsheet formulas in visitor text (=, +, -, @ at the start). */
    private function csvSafe(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}
