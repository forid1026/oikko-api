@php
    // [label, font-awesome icon, route name, route params, badge count]
    $newCount = fn (string $model, string $status) => $model::where('status', $status)->count();
    $nav = [
        'Overview' => [
            ['Dashboard', 'house', 'admin.dashboard'],
        ],
        'Website' => [
            ['Hero slider',   'images',             'admin.sliders.index'],
            ['Projects',      'hand-holding-heart', 'admin.projects.index'],
            ['Categories',    'tags',               'admin.project-categories.index'],
            ['Funds',         'piggy-bank',         'admin.funds.index'],
            ['Gallery',       'camera',             'admin.gallery.index'],
            ['Team',          'users',              'admin.team.index'],
            ['Milestones',    'flag',               'admin.milestones.index'],
            ['Partners',      'handshake',          'admin.partners.index'],
            ['Ways to join',  'user-plus',          'admin.join-types.index'],
            ['Pages',         'file-lines',         'admin.pages.index'],
        ],
        'Blog' => [
            ['Posts',      'pen-nib', 'admin.blogs.index'],
            ['Topics',     'tag',     'admin.blog-categories.index'],
        ],
        'Donation' => [
            ['Donation info',   'circle-info',   'admin.settings.edit', ['group' => 'donation']],
            ['Payment numbers', 'mobile-screen', 'admin.payment-methods.index'],
            ['What a gift does','coins',         'admin.impact-tiers.index'],
        ],
        'Inbox' => [
            ['Donations',        'hand-holding-dollar', 'admin.donations.index',     [], $newCount(\App\Models\Donation::class, 'pending')],
            ['Contact messages', 'envelope',            'admin.contacts.index',      [], $newCount(\App\Models\ContactMessage::class, 'new')],
            ['Join requests',    'user-check',          'admin.join-requests.index', [], $newCount(\App\Models\JoinRequest::class, 'new')],
            ['Newsletter',       'paper-plane',         'admin.subscribers.index'],
        ],
        'Settings' => [
            ['Site settings', 'gear',     'admin.settings.edit', ['group' => 'site']],
            ['Founder',       'user-tie', 'admin.settings.edit', ['group' => 'founder']],
            ['Clear cache',   'broom',    'admin.cache.index'],
            ['My profile',    'user',     'admin.profile.edit'],
        ],
    ];
@endphp

<nav>
  @foreach ($nav as $group => $items)
    <p class="nav-label">{{ $group }}</p>
    @foreach ($items as $it)
      @php
          [$label, $icon, $name] = $it;
          $params = $it[3] ?? [];
          $badge  = $it[4] ?? 0;
          $on = $params
              ? request()->routeIs(\Illuminate\Support\Str::beforeLast($name, '.') . '.*') && request()->route('group') === ($params['group'] ?? null)
              : ($name === 'admin.dashboard' ? request()->routeIs($name) : request()->routeIs(\Illuminate\Support\Str::beforeLast($name, '.') . '.*'));
      @endphp
      <a class="nav-item {{ $on ? 'active' : '' }}" href="{{ route($name, $params) }}">
        <i class="fa-solid fa-{{ $icon }} nav-fa"></i>{{ $label }}
        @if ($badge)<em style="margin-left:auto;background:#f59e0b;color:#111;font-style:normal;border-radius:999px;padding:0 7px;font-size:11px;font-weight:800">{{ $badge }}</em>@endif
      </a>
    @endforeach
  @endforeach
</nav>
