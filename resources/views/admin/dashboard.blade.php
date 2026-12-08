@extends('layouts.admin', ['title' => 'Dashboard'])
@section('crumb', 'Dashboard')

@section('content')
    @php($overall = (int) round(collect($seo)->pluck('percent')->filter(fn($p) => $p !== null)->avg() ?? 0))

    <section class="db-hero">
        <div class="db-hero-body">
            <div>
                <span class="db-date">{{ now()->format('l, j F Y') }}</span>
                <h1>{{ $greeting }}, {{ $firstName }} 👋</h1>

                @if (count($attention))
                    <ul class="db-attn">
                        @foreach ($attention as $a)
                            <li><i class="dot {{ $a['tone'] }}"></i>@if ($a['route'])<a href="{{ $a['route'] }}" style="color:inherit">{{ $a['text'] }}</a>@else{{ $a['text'] }}@endif</li>
                        @endforeach
                    </ul>
                @else
                    <p class="db-sub">Everything looks in order. Nothing needs your attention right now.</p>
                @endif
            </div>

            <div class="db-actions">
                <a class="u-btn u-btn-white" href="{{ route('admin.projects.create') }}"><i class="fa-solid fa-plus"></i>Add project</a>
                <a class="u-btn u-btn-glass" href="{{ route('admin.gallery.create') }}"><i class="fa-solid fa-camera"></i>Add photo</a>
                @if (Route::has('admin.blogs.create'))
                    <a class="u-btn u-btn-glass" href="{{ route('admin.blogs.create') }}"><i class="fa-solid fa-pen-nib"></i>Write post</a>
                @endif
            </div>
        </div>
    </section>

    <section class="db-tiles" aria-label="Content overview">
        @foreach ($tiles as $t)
            @php($live = Route::has($t['route']))
            <a class="db-tile t-{{ $t['tone'] }} {{ $live ? '' : 'soon' }}" href="{{ $live ? route($t['route']) : '#' }}" @unless ($live) aria-disabled="true" tabindex="-1" @endunless>
                <span class="db-tile-ico"><i class="fa-solid fa-{{ $t['icon'] }}"></i></span>
                <b class="db-tile-count" data-count="{{ $t['count'] }}">{{ number_format($t['count']) }}</b>
                <span class="db-tile-label">{{ $t['label'] }}</span>
                <small class="db-tile-sub">{{ $live ? ($t['sub'] ?: 'Manage') : 'Coming soon' }}</small>
            </a>
        @endforeach
    </section>

    <section class="db-split">
        <article class="db-card">
            <div class="db-card-h">
                <div>
                    <h3>Latest donations</h3>
                    <p>Donors who told us what they sent</p>
                </div>
                <a class="db-link" href="{{ route('admin.donations.index') }}">View all →</a>
            </div>

            @forelse ($donations as $d)
                <a class="db-evt" href="{{ route('admin.donations.show', $d->id) }}" style="color:inherit;text-decoration:none">
                    <div class="db-date-box"><b>{{ $d->created_at->format('d') }}</b><small>{{ $d->created_at->format('M') }}</small></div>
                    <div class="db-grow">
                        <b>৳ {{ number_format($d->amount) }} · {{ $d->name ?: 'Anonymous' }}</b>
                        <small>{{ collect([$d->fund_title, strtoupper($d->method), 'TrxID ' . $d->trx_id])->filter()->implode('  |  ') }}</small>
                    </div>
                    <span class="u-pill {{ $d->status === 'pending' ? 'wait' : ($d->status === 'verified' ? 'ok' : 'bad') }}">{{ ucfirst($d->status) }}</span>
                </a>
            @empty
                <div class="db-empty">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                    <b>No donations yet</b>
                    <p>When a donor fills the confirmation form on /donate, it shows up here to verify.</p>
                </div>
            @endforelse
        </article>

        <article class="db-card">
            <div class="db-card-h">
                <div>
                    <h3>SEO health</h3>
                    <p>Pages with a meta title and description</p>
                </div>
            </div>

            <div class="db-seo-wrap">
                <div class="db-donut" style="--p: {{ $overall }}"><b>{{ $overall }}%</b></div>
                <p class="muted" style="margin:0;font-size:13px">Overall completeness across all content types. Aim for 90% or more.</p>
            </div>

            <ul class="db-seo">
                @foreach ($seo as $row)
                    @php($p = $row['percent'])
                    <li>
                        <div class="db-seo-top">
                            <span>{{ $row['label'] }}</span>
                            <small>
                                @if ($p === null)
                                    No pages yet
                                @elseif ($row['missing'] === 0)
                                    All {{ $row['total'] }} complete
                                @else
                                    {{ $row['total'] - $row['missing'] }} of {{ $row['total'] }} complete
                                @endif
                            </small>
                        </div>
                        <div class="db-bar"><i class="{{ $p === null ? '' : ($p >= 90 ? 'good' : ($p >= 60 ? 'mid' : '')) }}" style="width: {{ $p ?? 0 }}%"></i></div>
                    </li>
                @endforeach
            </ul>
        </article>
    </section>

    <section class="db-split even">
        <article class="db-card">
            <div class="db-card-h">
                <div>
                    <h3>Latest blog posts</h3>
                    <p>Your newest articles</p>
                </div>
                @if (Route::has('admin.blogs.index'))
                    <a class="db-link" href="{{ route('admin.blogs.index') }}">View all →</a>
                @endif
            </div>

            @forelse ($posts as $b)
                <div class="db-post">
                    @if ($b->featured_image_url)
                        <img class="db-thumb" src="{{ $b->featured_image_url }}" alt="" loading="lazy">
                    @else
                        <span class="db-thumb"><i class="fa-regular fa-image"></i></span>
                    @endif
                    <div class="db-grow">
                        <b>{{ $b->title ?: 'Untitled post' }}</b>
                        <small>{{ $b->category?->name ?? 'Uncategorised' }} | {{ $b->created_at->format('j M Y') }}</small>
                    </div>
                </div>
            @empty
                <div class="db-empty">
                    <i class="fa-solid fa-pen-nib"></i>
                    <b>No posts yet</b>
                    <p>Your newest articles will show up here.</p>
                </div>
            @endforelse
        </article>

        <article class="db-card">
            <div class="db-card-h">
                <div>
                    <h3>Website API</h3>
                    <p>All endpoints your frontend can call ({{ count($apis) }})</p>
                </div>
                <button class="u-btn u-btn-sm" type="button" data-copy="{{ $apiBase }}"><i class="fa-regular fa-copy"></i>Copy base URL</button>
            </div>
            <ul class="db-api" style="max-height:420px;overflow:auto">
                @foreach ($apis as $a)
                    <li class="{{ $a['live'] ? '' : 'off' }}">
                        <code>{{ $a['method'] }} {{ $a['path'] }}</code>
                        <span class="u-pill {{ $a['live'] ? 'ok' : 'wait' }}">
                            @if ($a['live'])
                                <i class="db-live"></i>
                            @endif{{ $a['live'] ? 'Live' : 'Planned' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </article>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-count]').forEach(el => {
            const end = +el.dataset.count;
            if (!end) return;
            const t0 = performance.now(),
                dur = 700;
            (function step(t) {
                const k = Math.min((t - t0) / dur, 1),
                    e = 1 - Math.pow(1 - k, 3);
                el.textContent = Math.round(end * e).toLocaleString();
                if (k < 1) requestAnimationFrame(step);
            })(t0);
        });
    </script>
@endpush
