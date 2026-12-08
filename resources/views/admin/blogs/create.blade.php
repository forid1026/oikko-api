@extends('layouts.admin', ['title' => 'Create post'])
@section('crumb', 'Blog posts / Create')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.blogs.index') }}">Blog posts</a><span>/</span><span>Create</span></nav>
            <h1>Create post</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.blogs.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.blogs._form')

        <div class="u-actionbar">
            <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-check"></i>Create</button>
            <button class="u-btn" type="submit" name="create_another" value="1">Create &amp; create another</button>
            <span class="sp"></span>
            <a class="u-btn" href="{{ route('admin.blogs.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('admin/form.js') }}"></script>
@endpush
