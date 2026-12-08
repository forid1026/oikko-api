@extends('layouts.admin', ['title' => 'Edit post'])
@section('crumb', 'Blog posts / Edit')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs">
                <a href="{{ route('admin.blogs.index') }}">Blog posts</a><span>/</span>
                <span>{{ \Illuminate\Support\Str::limit($blog->title, 30) }}</span><span>/</span><span>Edit</span>
            </nav>
            <h1>Edit post</h1>
        </div>
        <div class="u-head-actions">
            <form method="POST" action="{{ route('admin.blogs.destroy', $blog) }}" data-confirm="“{{ $blog->title }}” and its image will be removed from your website.">
                @csrf @method('DELETE')
                <button class="u-btn u-btn-danger" type="submit"><i class="fa-solid fa-trash-can"></i>Delete</button>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.blogs.update', $blog) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('admin.blogs._form')

        <div class="u-actionbar">
            <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i>Save changes</button>
            <a class="u-btn" href="{{ route('admin.blogs.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('admin/form.js') }}"></script>
@endpush
