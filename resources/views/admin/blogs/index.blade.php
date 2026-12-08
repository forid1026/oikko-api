@extends('layouts.admin', ['title' => 'Blog posts'])
@section('crumb', 'Blog posts')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>Blog posts</span></nav>
            <h1>Blog posts</h1>
        </div>
        <div class="u-head-actions">
            <a class="u-btn" href="{{ route('admin.blog-categories.index') }}"><i class="fa-solid fa-tags"></i>Categories</a>
            <a class="u-btn u-btn-primary" href="{{ route('admin.blogs.create') }}"><i class="fa-solid fa-plus"></i>New post</a>
        </div>
    </div>

    <div class="u-panel">
        <form class="u-toolbar" id="filterForm" method="GET" action="{{ route('admin.blogs.index') }}">
            <div class="u-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search title or slug…" autocomplete="off">
            </div>

            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="u-tabs">
                @foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Drafts'] as $key => $label)
                    <a class="u-tab {{ (string) request('status') === (string) $key ? 'on' : '' }}" href="{{ route('admin.blogs.index', array_filter(['search' => request('search'), 'category' => request('category'), 'status' => $key, 'per_page' => request('per_page')])) }}">
                        {{ $label }} <small>{{ $counts[$key === '' ? 'all' : $key] }}</small>
                    </a>
                @endforeach
            </div>

            <select class="u-select" name="category" aria-label="Filter by category" style="margin-left:0">
                <option value="">All categories</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>

            <select class="u-select" name="per_page" aria-label="Rows per page">
                @foreach ([10, 25, 50] as $n)
                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} per page</option>
                @endforeach
            </select>
        </form>

        <form id="bulkForm" method="POST" action="{{ route('admin.blogs.bulk') }}">
            @csrf
            <input type="hidden" name="action" id="bulkAction">
        </form>

        <div class="u-bulk" id="bulkBar">
            <span><b id="bulkCount">0</b> selected</span>
            <button type="button" class="u-btn u-btn-sm" data-bulk="activate"><i class="fa-solid fa-eye"></i>Publish</button>
            <button type="button" class="u-btn u-btn-sm" data-bulk="deactivate"><i class="fa-solid fa-eye-slash"></i>Move to drafts</button>
            <button type="button" class="u-btn u-btn-sm u-btn-danger" data-bulk="delete"><i class="fa-solid fa-trash-can"></i>Delete</button>
            <span class="sp"></span>
            <button type="button" class="u-btn u-btn-sm" id="bulkClear">Deselect all</button>
        </div>

        @if ($blogs->isEmpty())
            <div class="u-empty">
                <div class="ring"><i class="fa-solid fa-pen-nib"></i></div>
                @if ($counts['all'] === 0)
                    <b>No posts yet</b>
                    <p>Write your first article to share news and tips with visitors.</p>
                    <a class="u-btn u-btn-primary" href="{{ route('admin.blogs.create') }}">Write your first post</a>
                @else
                    <b>No results found</b>
                    <p>Try a different search or clear the filters.</p>
                    <a class="u-btn" href="{{ route('admin.blogs.index') }}">Clear filters</a>
                @endif
            </div>
        @else
            <div class="u-scroll">
                <table class="u-table">
                    <thead>
                        <tr>
                            <th class="w-chk"><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                            <th>Image</th>
                            <th>Post</th>
                            <th>Category</th>
                            <th>Published</th>
                            <th>Status</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($blogs as $b)
                            @php($state = $b->state())
                            <tr data-id="{{ $b->id }}">
                                <td><input type="checkbox" class="row-check" name="ids[]" value="{{ $b->id }}" form="bulkForm" aria-label="Select {{ $b->title }}"></td>
                                <td>
                                    @if ($b->featured_image_url)
                                        <img class="u-thumb" src="{{ $b->featured_image_url }}" alt="{{ $b->alter_txt ?: $b->title }}" loading="lazy">
                                    @else
                                        <span class="u-thumb" style="display:grid;place-items:center;color:var(--u-mute)"><i class="fa-regular fa-image"></i></span>
                                    @endif
                                </td>
                                <td class="u-cell">
                                    <b>{{ \Illuminate\Support\Str::limit($b->title, 60) }}</b>
                                    <small>/{{ $b->slug }}</small>
                                </td>
                                <td>
                                    @if ($b->category)
                                        <span class="u-badge">{{ $b->category->name }}</span>
                                    @else
                                        <span class="muted">Uncategorised</span>
                                    @endif
                                </td>
                                <td><span class="muted">{{ $b->published_at?->format('j M Y') ?? '—' }}</span></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px">
                                        <form method="POST" action="{{ route('admin.blogs.toggle', $b) }}">
                                            @csrf @method('PATCH')
                                            <button class="switch {{ $b->is_published ? 'on' : '' }}" role="switch" aria-checked="{{ $b->is_published ? 'true' : 'false' }}" aria-label="{{ $b->is_published ? 'Move to drafts' : 'Publish' }} {{ $b->title }}" title="{{ $b->is_published ? 'Published' : 'Draft' }}"></button>
                                        </form>
                                        @if ($state === 'scheduled')
                                            <span class="u-pill wait">Scheduled</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="u-acts">
                                        <a class="u-ib" href="{{ route('admin.blogs.edit', $b) }}" aria-label="Edit {{ $b->title }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <form method="POST" action="{{ route('admin.blogs.destroy', $b) }}" data-confirm="“{{ $b->title }}” and its image will be removed from your website.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="u-ib danger" aria-label="Delete {{ $b->title }}" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="u-foot">
                <span>Showing {{ $blogs->firstItem() }} to {{ $blogs->lastItem() }} of {{ $blogs->total() }} results</span>
                {{ $blogs->onEachSide(1)->links('admin.partials.pagination') }}
            </div>
        @endif
    </div>

    <dialog id="bulkDlg" class="dlg" data-label="post">
        <h3>Delete selected posts?</h3>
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
