@extends('layouts.admin', ['title' => 'Blog categories'])
@section('crumb', 'Blog categories')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>Blog categories</span></nav>
            <h1>Blog categories</h1>
        </div>
        <div class="u-head-actions">
            <a class="u-btn u-btn-primary" href="{{ route('admin.blog-categories.create') }}"><i class="fa-solid fa-plus"></i>New category</a>
        </div>
    </div>

    <div class="u-panel">
        <form class="u-toolbar" id="filterForm" method="GET" action="{{ route('admin.blog-categories.index') }}">
            <div class="u-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Search by name or slug…" autocomplete="off">
            </div>
            <select class="u-select" name="per_page" aria-label="Rows per page">
                @foreach ([10, 25, 50] as $n)
                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} per page</option>
                @endforeach
            </select>
        </form>

        <form id="bulkForm" method="POST" action="{{ route('admin.blog-categories.bulk') }}">
            @csrf
            <input type="hidden" name="action" id="bulkAction">
        </form>

        <div class="u-bulk" id="bulkBar">
            <span><b id="bulkCount">0</b> selected</span>
            <button type="button" class="u-btn u-btn-sm u-btn-danger" data-bulk="delete"><i class="fa-solid fa-trash-can"></i>Delete</button>
            <span class="sp"></span>
            <button type="button" class="u-btn u-btn-sm" id="bulkClear">Deselect all</button>
        </div>

        @if ($categories->isEmpty())
            <div class="u-empty">
                <div class="ring"><i class="fa-solid fa-tags"></i></div>
                @if ($total === 0)
                    <b>No categories yet</b>
                    <p>Create categories to organise your blog posts.</p>
                    <a class="u-btn u-btn-primary" href="{{ route('admin.blog-categories.create') }}">Create your first category</a>
                @else
                    <b>No results found</b>
                    <p>Try a different search.</p>
                    <a class="u-btn" href="{{ route('admin.blog-categories.index') }}">Clear search</a>
                @endif
            </div>
        @else
            <div class="u-scroll">
                <table class="u-table">
                    <thead>
                        <tr>
                            <th class="w-chk"><input type="checkbox" id="checkAll" aria-label="Select all"></th>
                            <th>Image</th>
                            <th>Category</th>
                            <th>Posts</th>
                            <th>SEO</th>
                            <th>Updated</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $c)
                            <tr data-id="{{ $c->id }}">
                                <td><input type="checkbox" class="row-check" name="ids[]" value="{{ $c->id }}" form="bulkForm" aria-label="Select {{ $c->name }}"></td>
                                <td>
                                    @if ($c->image_url)
                                        <img class="u-thumb" src="{{ $c->image_url }}" alt="{{ $c->name }}" loading="lazy">
                                    @else
                                        <span class="u-thumb" style="display:grid;place-items:center;color:var(--u-mute)"><i class="fa-regular fa-image"></i></span>
                                    @endif
                                </td>
                                <td class="u-cell"><b>{{ $c->name }}</b><small>/{{ $c->slug }}</small></td>
                                <td>
                                    <a class="u-badge" href="{{ route('admin.blogs.index', ['category' => $c->id]) }}" style="text-decoration:none">{{ $c->blogs_count }} {{ \Illuminate\Support\Str::plural('post', $c->blogs_count) }}</a>
                                </td>
                                <td>
                                    @if ($c->meta_title && $c->meta_description)
                                        <span class="u-pill ok">Complete</span>
                                    @else
                                        <span class="u-pill wait">Missing</span>
                                    @endif
                                </td>
                                <td><span class="muted">{{ $c->updated_at?->diffForHumans() }}</span></td>
                                <td>
                                    <div class="u-acts">
                                        <a class="u-ib" href="{{ route('admin.blog-categories.edit', $c) }}" aria-label="Edit {{ $c->name }}" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <form method="POST" action="{{ route('admin.blog-categories.destroy', $c) }}" data-confirm="“{{ $c->name }}” will be removed. Categories that still have posts cannot be deleted.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="u-ib danger" aria-label="Delete {{ $c->name }}" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="u-foot">
                <span>Showing {{ $categories->firstItem() }} to {{ $categories->lastItem() }} of {{ $categories->total() }} results</span>
                {{ $categories->onEachSide(1)->links('admin.partials.pagination') }}
            </div>
        @endif
    </div>

    <dialog id="bulkDlg" class="dlg" data-label="categor">
        <h3>Delete selected categories?</h3>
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
