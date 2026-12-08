@extends('layouts.admin', ['title' => 'Create category'])
@section('crumb', 'Blog categories / Create')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.blog-categories.index') }}">Blog categories</a><span>/</span><span>Create</span></nav>
            <h1>Create category</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.blog-categories.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.blog-categories._form')

        <div class="u-actionbar">
            <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-check"></i>Create</button>
            <button class="u-btn" type="submit" name="create_another" value="1">Create &amp; create another</button>
            <span class="sp"></span>
            <a class="u-btn" href="{{ route('admin.blog-categories.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('admin/form.js') }}"></script>
@endpush
