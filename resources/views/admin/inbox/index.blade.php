@extends('layouts.admin', ['title' => $labels[1]])
@section('crumb', $labels[1])

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>{{ $labels[1] }}</span></nav>
            <h1>{{ $labels[1] }}</h1>
        </div>
        <div class="u-head-actions">
            <a class="u-btn" href="{{ route("admin.$r.export", request()->only('status', 'search')) }}"><i class="fa-solid fa-file-csv"></i>Export CSV</a>
        </div>
    </div>

    <div class="u-panel">
        <form class="u-toolbar" id="filterForm" method="GET" action="{{ route("admin.$r.index") }}">
            <div class="u-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search…" autocomplete="off">
            </div>
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="u-tabs">
                <a class="u-tab {{ request('status') ? '' : 'on' }}" href="{{ route("admin.$r.index", array_filter(['search' => request('search')])) }}">All <small>{{ $total }}</small></a>
                @foreach ($statuses as $s)
                    <a class="u-tab {{ request('status') === $s ? 'on' : '' }}" href="{{ route("admin.$r.index", array_filter(['search' => request('search'), 'status' => $s])) }}">{{ ucfirst($s) }} <small>{{ $counts[$s] ?? 0 }}</small></a>
                @endforeach
            </div>
        </form>

        <form id="bulkForm" method="POST" action="{{ route("admin.$r.bulk") }}">
            @csrf
            <input type="hidden" name="action" id="bulkAction">
        </form>

        <div class="u-bulk" id="bulkBar">
            <span><b id="bulkCount">0</b> selected</span>
            @foreach ($statuses as $s)
                <button type="button" class="u-btn u-btn-sm" data-bulk="status:{{ $s }}">Mark {{ $s }}</button>
            @endforeach
            <button type="button" class="u-btn u-btn-sm u-btn-danger" data-bulk="delete"><i class="fa-solid fa-trash-can"></i>Delete</button>
            <span class="sp"></span>
            <button type="button" class="u-btn u-btn-sm" id="bulkClear">Deselect all</button>
        </div>

        @if ($items->isEmpty())
            <div class="u-empty">
                <div class="ring"><i class="fa-solid fa-{{ $icon }}"></i></div>
                @if ($total === 0)
                    <b>Nothing here yet</b>
                    <p>When visitors send this form on the website, it shows up here.</p>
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
                            @foreach ($columns as $label => $fn)<th>{{ $label }}</th>@endforeach
                            <th>Status</th>
                            <th>Received</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $m)
                            <tr data-id="{{ $m->id }}" @if ($m->status === $fresh) style="font-weight:600" @endif>
                                <td><input type="checkbox" class="row-check" name="ids[]" value="{{ $m->id }}" form="bulkForm" aria-label="Select #{{ $m->id }}"></td>
                                @foreach ($columns as $fn)
                                    <td @if ($loop->first) class="u-cell" @endif>
                                        @if ($loop->first)<b><a href="{{ route("admin.$r.show", $m->id) }}" style="color:inherit">{{ $fn($m) }}</a></b>@else<span class="muted">{{ $fn($m) ?: '—' }}</span>@endif
                                    </td>
                                @endforeach
                                <td><span class="u-pill {{ $m->status === $fresh ? 'wait' : (in_array($m->status, ['rejected', 'closed', 'unsubscribed']) ? 'bad' : 'ok') }}">{{ ucfirst($m->status) }}</span></td>
                                <td><span class="muted" title="{{ $m->created_at }}">{{ $m->created_at?->diffForHumans() }}</span></td>
                                <td>
                                    <div class="u-acts">
                                        <a class="u-ib" href="{{ route("admin.$r.show", $m->id) }}" title="Open"><i class="fa-solid fa-eye"></i></a>
                                        <form method="POST" action="{{ route("admin.$r.destroy", $m->id) }}" data-confirm="This {{ $labels[0] }} will be deleted permanently.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="u-ib danger" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="u-foot">
                <span>Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }} results</span>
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
