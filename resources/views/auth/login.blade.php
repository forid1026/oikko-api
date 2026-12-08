<!doctype html>
<html lang="en">

<head>
    @include('admin.partials.head', ['title' => 'Sign in'])
</head>

<body class="lg-body">

    <main class="lg-wrap">
        <div class="lg-card">
            <div class="lg-brand">
                @if (file_exists(public_path('logo.png')))
                    <img class="lg-logo-img" src="{{ asset('logo.png') }}" alt="{{ config('app.name') }} logo">
                @else
                    <span class="lg-logo"><i class="fa-solid fa-layer-group"></i></span>
                    <span class="lg-name">{{ config('app.name') }}</span>
                @endif
            </div>
            <h1>Welcome back</h1>
            <p class="lg-sub">Sign in to manage your website.</p>

            <form method="POST" action="{{ route('login.store') }}" id="loginForm" novalidate>
                @csrf

                <div class="lg-field">
                    <label for="email">Email address</label>
                    <div class="lg-input @error('email') is-invalid @enderror">
                        <i class="fa-regular fa-envelope"></i>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="you@company.com" required autofocus>
                    </div>
                    @error('email')
                        <small class="lg-err">{{ $message }}</small>
                    @enderror
                </div>

                <div class="lg-field">
                    <label for="password">Password</label>
                    <div class="lg-input @error('password') is-invalid @enderror">
                        <i class="fa-solid fa-lock"></i>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                        <button type="button" id="togglePw" class="lg-eye" aria-label="Show password"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    @error('password')
                        <small class="lg-err">{{ $message }}</small>
                    @enderror
                </div>

                <label class="lg-check">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me signed in</span>
                </label>

                <button class="lg-submit" type="submit" id="loginBtn">
                    <span>Sign in</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <p class="lg-foot">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    </main>

    <script>
        const pw = document.getElementById('password');
        const eye = document.getElementById('togglePw');

        eye.addEventListener('click', () => {
            const show = pw.type === 'password';
            pw.type = show ? 'text' : 'password';
            eye.innerHTML = '<i class="fa-regular fa-eye' + (show ? '-slash' : '') + '"></i>';
            eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });

        document.getElementById('loginForm').addEventListener('submit', () => {
            const btn = document.getElementById('loginBtn');
            btn.disabled = true;
            btn.querySelector('span').textContent = 'Signing in…';
        });
    </script>
</body>

</html>
