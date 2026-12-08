@extends('layouts.admin', ['title' => 'My profile'])
@section('crumb', 'My profile')

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span><span>My profile</span></nav>
            <h1>My profile</h1>
        </div>
    </div>

    <div class="u-form">
        <div class="u-col">
            {{-- Name and email --}}
            <form method="POST" action="{{ route('admin.profile.update') }}" novalidate>
                @csrf @method('PUT')
                <section class="u-sec">
                    <div class="u-sec-h">
                        <h3>Account details</h3>
                        <p>Your name and the email you use to sign in.</p>
                    </div>
                    <div class="u-sec-b">
                        <div class="u-two">
                            <div class="field">
                                <label for="name">Name</label>
                                <input id="name" name="name" autocomplete="name" value="{{ old('name', $user->name) }}" class="@error('name') is-invalid @enderror">
                                @error('name')
                                    <small class="err">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="field">
                                <label for="email">Email</label>
                                <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email', $user->email) }}" class="@error('email') is-invalid @enderror">
                                @error('email')
                                    <small class="err">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                        <div class="u-actionbar" style="position:static;box-shadow:none;border:0;padding:0;margin-top:8px">
                            <button class="u-btn u-btn-primary" type="submit">Save profile</button>
                        </div>
                    </div>
                </section>
            </form>

            {{-- Password --}}
            <form method="POST" action="{{ route('admin.profile.password') }}" novalidate>
                @csrf @method('PUT')
                <section class="u-sec">
                    <div class="u-sec-h">
                        <h3>Change password</h3>
                        <p>Use at least 8 characters with letters and numbers. You stay signed in here; other browsers are signed out.</p>
                    </div>
                    <div class="u-sec-b">
                        <div class="field">
                            <label for="current_password">Current password</label>
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password" class="@error('current_password', 'password') is-invalid @enderror">
                            @error('current_password', 'password')
                                <small class="err">{{ $message }}</small>
                            @enderror
                        </div>
                        <div class="u-two">
                            <div class="field">
                                <label for="password">New password</label>
                                <input id="password" type="password" name="password" autocomplete="new-password" class="@error('password', 'password') is-invalid @enderror">
                                @error('password', 'password')
                                    <small class="err">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="field">
                                <label for="password_confirmation">Confirm new password</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                            </div>
                        </div>
                        <div class="u-actionbar" style="position:static;box-shadow:none;border:0;padding:0;margin-top:8px">
                            <button class="u-btn u-btn-primary" type="submit">Change password</button>
                        </div>
                    </div>
                </section>
            </form>

            <section class="u-sec">
                <div class="u-sec-b u-meta">
                    <div><span>Account created</span><b>{{ $user->created_at?->format('d M Y') }}</b></div>
                </div>
            </section>
        </div>
    </div>
@endsection
