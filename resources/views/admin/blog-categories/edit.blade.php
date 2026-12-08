@extends('layouts.admin', ['title' => 'Edit category'])
@section('crumb', 'Blog categories / Edit')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs">
                <a href="{{ route('admin.blog-categories.index') }}">Blog categories</a><span>/</span>
                <span>{{ \Illuminate\Support\Str::limit($category->name, 30) }}</span><span>/</span><span>Edit</span>
            </nav>
            <h1>Edit category</h1>
        </div>
        <div class="u-head-actions">
            <form method="POST" action="{{ route('admin.blog-categories.destroy', $category) }}" data-confirm="“{{ $category->name }}” will be removed. Categories that still have posts cannot be deleted.">
                @csrf @method('DELETE')
                <button class="u-btn u-btn-danger" type="submit"><i class="fa-solid fa-trash-can"></i>Delete</button>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.blog-categories.update', $category) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('admin.blog-categories._form')

        <div class="u-actionbar">
            <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i>Save changes</button>
            <a class="u-btn" href="{{ route('admin.blog-categories.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('admin/form.js') }}"></script>
@endpush
