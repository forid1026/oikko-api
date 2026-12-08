@extends('layouts.admin', ['title' => $page['title']])
@section('crumb', 'Settings / ' . $page['title'])

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>{{ $page['title'] }}</span></nav>
            <h1>{{ $page['title'] }}</h1>
            <p class="muted" style="margin:4px 0 0">{{ $page['intro'] }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update', $group) }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        @include('admin.fields.layout', ['fields' => $page['fields'], 'values' => $values, 'exists' => true, 'meta' => []])

        <div class="u-actionbar">
            <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i>Save changes</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('admin/form.js') }}"></script>
@endpush
