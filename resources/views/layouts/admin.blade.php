<!doctype html>
<html lang="en">
<head>
  @include('admin.partials.head', ['title' => $title ?? 'Admin'])
</head>
<body>
@include('admin.partials.icons')

<div class="app">
  <div class="scrim" id="scrim"></div>

  <aside class="side" id="side">
    <a class="brand light" href="{{ route('admin.dashboard') }}">
      <span class="mark"><img src="{{ asset('logo.png') }}" alt="" style="width:100%;height:100%;object-fit:contain;border-radius:inherit"></span>
      <span>ঐক্য Admin</span>
    </a>

    @include('admin.partials.nav')

    <div class="me">
      <a href="{{ route('admin.profile.edit') }}" class="me-link" title="My profile" style="display:contents;color:inherit;text-decoration:none">
        <span class="av">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <div class="me-text">
          <b>{{ auth()->user()->name }}</b>
          <small>{{ auth()->user()->email }}</small>
        </div>
      </a>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="icon-btn dark" title="Sign out" aria-label="Sign out"><svg class="i"><use href="#i-logout"/></svg></button>
      </form>
    </div>
  </aside>

  <div class="main">
    <header class="top">
      <button class="icon-btn only-mobile" id="menuBtn" aria-label="Open menu"><svg class="i"><use href="#i-menu"/></svg></button>
      <div class="crumb">@yield('crumb', 'Dashboard')</div>
      <div class="top-actions">
        <button class="icon-btn" id="themeBtn" aria-label="Toggle theme"><svg class="i"><use href="#i-moon"/></svg></button>
      </div>
    </header>

    <main class="page">
      @yield('content')
    </main>
  </div>
</div>

<div id="toasts" class="toasts" aria-live="polite">
  @if (session('success'))<div class="toast" data-flash>{{ session('success') }}</div>@endif
  @if (session('error'))<div class="toast bad" data-flash>{{ session('error') }}</div>@endif
</div>

<dialog id="confirmDlg" class="dlg">
  <h3>Are you sure?</h3>
  <p class="muted" id="dlgMsg"></p>
  <div class="dlg-actions">
    <button class="btn" id="dlgNo" type="button">Cancel</button>
    <button class="btn btn-danger" id="dlgYes" type="button">Delete</button>
  </div>
</dialog>

<script src="{{ asset('admin/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
