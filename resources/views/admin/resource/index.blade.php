@extends('layouts.admin', ['title' => $labels[1]])
@section('crumb', $labels[1])

@section('content')
    @php($base = array_filter(['search' => request('search'), 'status' => request('status'), 'per_page' => request('per_page')] + collect($filters)->keys()->mapWithKeys(fn ($p) => [$p => request($p)])->all(), fn ($v) => $v !== null && $v !== ''))
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>{{ $labels[1] }}</span></nav>
            <h1>{{ $labels[1] }}</h1>
        </div>
        <div class="u-head-actions">
            @stack('head-actions')
            <a class="u-btn u-btn-primary" href="{{ route("admin.$r.create") }}"><i class="fa-solid fa-plus"></i>New {{ $labels[0] }}</a>
        </div>
    </div>

    <div class="u-panel">
        <form class="u-toolbar" id="filterForm" method="GET" action="{{ route("admin.$r.index") }}">
            <div class="u-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search {{ strtolower($labels[1]) }}…" autocomplete="off">
            </div>

            @if ($toggle)
                <input type="hidden" name="status" value="{{ request('status') }}">
                <div class="u-tabs">
                    @foreach (['' => 'All', 'on' => $toggleLbl[0], 'off' => $toggleLbl[1]] as $key => $label)
                        <a class="u-tab {{ (string) request('status') === (string) $key ? 'on' : '' }}" href="{{ route("admin.$r.index", array_filter(['status' => $key] + $base)) }}">
                            {{ $label }} <small>{{ $counts[$key === '' ? 'all' : $key] }}</small>
                        </a>
                    @endforeach
                </div>
            @endif

            @foreach ($filters as $param => $filter)
                <select class="u-select" name="{{ $param }}" aria-label="{{ $filter['label'] }}" style="margin-left:0">
                    <option value="">{{ $filter['label'] }}</option>
                    @foreach ($filter['options'] as $v => $l)
                        <option value="{{ $v }}" @selected((string) request($param) === (string) $v)>{{ $l }}</option>
                    @endforeach
                </select>
            @endforeach

            <select class="u-select" name="per_page" aria-label="Rows per page">
                @foreach ([10, 25, 50, 100] as $n)
                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} per page</option>
                @endforeach
            </select>
        </form>

        <form id="bulkForm" method="POST" action="{{ route("admin.$r.bulk") }}">
            @csrf
            <input type="hidden" name="action" id="bulkAction">
        </form>

        <div class="u-bulk" id="bulkBar">
            <span><b id="bulkCount">0</b> selected</span>
            @if ($toggle)
                <button type="button" class="u-btn u-btn-sm" data-bulk="activate"><i class="fa-solid fa-eye"></i>{{ $toggleLbl[0] }}</button>
                <button type="button" class="u-btn u-btn-sm" data-bulk="deactivate"><i class="fa-solid fa-eye-slash"></i>{{ $toggleLbl[1] }}</button>
            @endif
            <button type="button" class="u-btn u-btn-sm u-btn-danger" data-bulk="delete"><i class="fa-solid fa-trash-can"></i>Delete</button>
            <span class="sp"></span>
            <button type="button" class="u-btn u-btn-sm" id="bulkClear">Deselect all</button>
        </div>

        @if ($items->isEmpty())
            <div class="u-empty">
                <div class="ring"><i class="fa-solid fa-{{ $icon }}"></i></div>
                @if ($counts['all'] === 0)
                    <b>No {{ strtolower($labels[1]) }} yet</b>
                    <p>Add the first one and it is ready for the website.</p>
                    <a class="u-btn u-btn-primary" href="{{ route("admin.$r.create") }}">Add {{ $labels[0] }}</a>
                @else
                    <b>No results found</b>
                    <p>Try a different search or clear the filters.</p>
                    <a class="u-btn" href="{{ route("admin.$r.index") }}">Clear filters</a>
                @endif
            </div>
        @else
            <div class="u-scroll">
                <table class="u-table">
                    <thead>
                        <tr>
                            <th class="w-chk"><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                            @if ($canReorder)<th class="w-grip"></th>@endif
                            @foreach ($columns as $c)<th>{{ $c['label'] }}</th>@endforeach
                            @if ($toggle)<th>{{ $toggleLbl[0] }}</th>@endif
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody @if ($canReorder) data-reorder-url="{{ route("admin.$r.reorder") }}" @endif>
                        @foreach ($items as $m)
                            @php($name = $titleOf($m))
                            <tr data-id="{{ $m->id }}">
                                <td><input type="checkbox" class="row-check" name="ids[]" value="{{ $m->id }}" form="bulkForm" aria-label="Select {{ $name }}"></td>
                                @if ($canReorder)
                                    <td class="w-grip"><span class="u-grip" title="Drag to reorder"><i class="fa-solid fa-grip-vertical"></i></span></td>
                                @endif
                                @foreach ($columns as $c)
                                    @php($v = $c['value']($m))
                                    <td @if (($c['type'] ?? 'text') === 'title') class="u-cell" @endif>
                                        @switch($c['type'] ?? 'text')
                                            @case('image')
                                                @if ($v)
                                                    <img class="u-thumb" src="{{ $v }}" alt="" loading="lazy" draggable="false">
                                                @else
                                                    <span class="u-thumb" style="display:grid;place-items:center;color:var(--u-mute)"><i class="fa-regular fa-image"></i></span>
                                                @endif
                                                @break
                                            @case('title')
                                                <b>{{ \Illuminate\Support\Str::limit($v, 70) }}</b>
                                                @isset($c['sub'])<small>{{ \Illuminate\Support\Str::limit($c['sub']($m), 80) }}</small>@endisset
                                                @break
                                            @case('badge')
                                                @if ($v !== null && $v !== '')<span class="u-badge">{{ $v }}</span>@else<span class="muted">—</span>@endif
                                                @break
                                            @case('dot')
                                                @if ($v)<span class="u-dot c-{{ $v[0] }}"></span>{{ $v[1] }}@else<span class="muted">—</span>@endif
                                                @break
                                            @default
                                                <span class="muted">{{ ($v === null || $v === '') ? '—' : $v }}</span>
                                        @endswitch
                                    </td>
                                @endforeach
                                @if ($toggle)
                                    <td>
                                        <form method="POST" action="{{ route("admin.$r.toggle", $m->id) }}">
                                            @csrf @method('PATCH')
                                            <button class="switch {{ $m->{$toggle} ? 'on' : '' }}" role="switch" aria-checked="{{ $m->{$toggle} ? 'true' : 'false' }}" aria-label="Switch {{ $name }}" title="{{ $m->{$toggle} ? $toggleLbl[0] : $toggleLbl[1] }}"></button>
                                        </form>
                                    </td>
                                @endif
                                <td>
                                    <div class="u-acts">
                                        <a class="u-ib" href="{{ route("admin.$r.edit", $m->id) }}" aria-label="Edit {{ $name }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <form method="POST" action="{{ route("admin.$r.destroy", $m->id) }}" data-confirm="“{{ $name }}” will be removed from your website.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="u-ib danger" aria-label="Delete {{ $name }}" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="u-foot">
                <span>Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }} results @if ($canReorder) · drag rows to change the order @endif</span>
                {{ $items->onEachSide(1)->links('admin.partials.pagination') }}
            </div>
        @endif
    </div>

    <dialog id="bulkDlg" class="dlg">
        <h3>Delete selected items?</h3>
        <p class="muted" id="bulkDlgMsg"></p>
        <div class="dlg-actions">
            <button class="btn" id="bulkDlgNo" type="button">Cancel</button>
            <button class="btn btn-danger" id="bulkDlgYes" type="button">Delete</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('admin/table.js') }}"></script>
@endpush
