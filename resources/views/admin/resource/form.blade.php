@php($editing = $item->exists)
@extends('layouts.admin', ['title' => ($editing ? 'Edit ' : 'New ') . $labels[0]])
@section('crumb', $labels[1] . ' / ' . ($editing ? 'Edit' : 'Create'))

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs">
                <a href="{{ route("admin.$r.index") }}">{{ $labels[1] }}</a><span>/</span>
                @if ($editing)<span>{{ \Illuminate\Support\Str::limit($title, 30) }}</span><span>/</span><span>Edit</span>@else<span>Create</span>@endif
            </nav>
            <h1>{{ $editing ? 'Edit ' . $labels[0] : 'Create ' . $labels[0] }}</h1>
        </div>
        @if ($editing)
            <div class="u-head-actions">
                <form method="POST" action="{{ route("admin.$r.destroy", $item->id) }}" data-confirm="“{{ $title }}” will be removed from your website.">
                    @csrf @method('DELETE')
                    <button class="u-btn u-btn-danger" type="submit"><i class="fa-solid fa-trash-can"></i>Delete</button>
                </form>
            </div>
        @endif
    </div>

    @if ($errors->any())
        <div class="u-panel" style="padding:12px 16px;margin-bottom:16px;border-left:4px solid #ef4444">
            <b>Please fix {{ $errors->count() }} {{ \Illuminate\Support\Str::plural('problem', $errors->count()) }} below.</b>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route("admin.$r.update", $item->id) : route("admin.$r.store") }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        @include('admin.fields.layout', ['fields' => $fields, 'values' => $values, 'exists' => $editing, 'meta' => $meta])

        <div class="u-actionbar">
            @if ($editing)
                <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i>Save changes</button>
            @else
                <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-check"></i>Create</button>
                <button class="u-btn" type="submit" name="create_another" value="1">Create &amp; create another</button>
            @endif
            <span class="sp"></span>
            <a class="u-btn" href="{{ route("admin.$r.index") }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('admin/form.js') }}"></script>
@endpush
