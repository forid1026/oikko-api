@extends('layouts.admin', ['title' => 'Clear cache'])
@section('crumb', 'Settings')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>Clear cache</span></nav>
            <h1>Clear cache</h1>
        </div>
    </div>

    <div class="u-form">
        <div class="u-col">
            <section class="u-sec">
                <div class="u-sec-h">
                    <h3>Clear all website cache</h3>
                    <p>Use this when the website still shows old data after you changed something.</p>
                </div>
                <div class="u-sec-b">
                    <p style="margin:0 0 10px">This clears:</p>
                    <ul style="margin:0 0 16px;padding-left:20px;line-height:1.8">
                        @foreach ($steps as $s)
                            <li>{{ $s }}</li>
                        @endforeach
                    </ul>
                    <p class="muted" style="margin:0 0 16px">It is safe: no data, images or settings are deleted. The first visit after clearing may be a little slower while the cache builds again.</p>
                    <form method="POST" action="{{ route('admin.cache.clear') }}" data-confirm="Clear all website cache now?">
                        @csrf
                        <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-broom"></i>Clear all cache</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
