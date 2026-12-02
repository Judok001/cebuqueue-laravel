<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('components.theme-init')
    <title>{{ config('app.name', 'CebuQueue') }}</title>
    <link rel="stylesheet" href="{{ asset('css/health-center-background.css') }}">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: var(--cq-bg); color: var(--cq-text); font-family: Arial, sans-serif; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px; width: min(100% - 32px, 1080px); margin: 0 auto; padding: 22px 0; }
        .brand { color: var(--cq-teal-deep); font-size: 22px; font-weight: 700; text-decoration: none; }
        .header nav { display: flex; align-items: center; gap: 10px; }
        .header nav a { padding: 10px 14px; border-radius: 8px; color: var(--cq-teal-deep); text-decoration: none; font-weight: 600; }
        .header nav a.active, .header nav a:hover { background: var(--cq-teal); color: var(--cq-accent-contrast); }
        main { display: grid; place-items: start center; padding: 48px 16px; }
        .card { width: min(100%, 440px); padding: 32px; border: 1px solid var(--cq-border); border-radius: 16px; background: var(--cq-panel); color: var(--cq-text); box-shadow: 0 8px 28px rgba(15, 92, 77, .1); }
        .card h1 { margin: 0 0 8px; color: var(--cq-teal-deep); font-size: 26px; }
        .intro { margin: 0 0 24px; color: var(--cq-muted); line-height: 1.5; }
        form { display: grid; gap: 10px; }
        label { margin-top: 8px; font-size: 14px; font-weight: 600; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 12px; border: 1px solid var(--cq-input-border); border-radius: 8px; background: var(--cq-input-bg); color: var(--cq-input-text); font: inherit; }
        input:focus { outline: 2px solid var(--cq-teal); outline-offset: 1px; }
        .remember { display: flex; align-items: center; gap: 8px; margin: 8px 0; font-size: 14px; }
        form button { width: 100%; margin-top: 10px; padding: 12px; border: 0; border-radius: 8px; background: var(--cq-teal); color: var(--cq-accent-contrast); cursor: pointer; font: inherit; font-weight: 700; }
        form button:hover { background: var(--cq-teal-hover); }
        .error { color: var(--cq-error); font-size: 14px; }
        .link { margin: 20px 0 0; text-align: center; color: var(--cq-muted); font-size: 14px; }
        .link a, .forgot-link { color: var(--cq-link); font-weight: 600; }
        .forgot-link { justify-self: end; font-size: 14px; }
        .status-message { color: var(--cq-text); }
        @media (max-width: 520px) {
            .header { align-items: flex-start; }
            .header nav { gap: 2px; }
            .header nav a { padding: 9px; font-size: 14px; }
            main { padding-top: 24px; }
            .card { padding: 24px 20px; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/cebuqueue-ui.css') }}">
</head>
<body class="login-layout">
    <header class="header">
        <a class="brand" href="{{ route('login') }}">CebuQueue</a>
        <nav aria-label="Account navigation">
            <x-theme-toggle />
            <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'active' : '' }}">Log in</a>
        </nav>
    </header>
    <main>
        <section class="card">
            @yield('content')
        </section>
    </main>
</body>
</html>