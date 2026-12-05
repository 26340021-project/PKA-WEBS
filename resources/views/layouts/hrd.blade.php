<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard HRD — Karier PT Putra Kusuma Agung' }}</title>
    <link rel="icon" href="{{ asset('images/pka-logo.jpeg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body class="hrd-admin-body">
    <div class="hrd-admin-shell">
        <aside class="hrd-sidebar">
            <a class="hrd-sidebar-brand" href="{{ route('hrd.dashboard') }}#overview">
                <img class="hrd-brand-mark" src="{{ asset('images/pka-logo.jpeg') }}" alt="Logo PKA">
                <span class="hrd-sidebar-brand-copy">
                    <strong>PUTRA KUSUMA</strong>
                    <small>HRD WORKSPACE</small>
                </span>
            </a>

            <span class="hrd-sidebar-label">WORKSPACE</span>
            <nav class="hrd-sidebar-nav" aria-label="Navigasi dashboard HRD">
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.dashboard')]) href="{{ route('hrd.dashboard') }}" @if (request()->routeIs('hrd.dashboard')) aria-current="page" @endif>
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                    <span>Ringkasan</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.listings.*')]) href="{{ route('hrd.listings.index') }}">
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18m-11 0v2h4v-2"/></svg>
                    <span>Lowongan</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.applications.*')]) href="{{ route('hrd.applications.index') }}">
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16M4 12h16M4 19h16"/><circle cx="8" cy="5" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="10" cy="19" r="1.5"/></svg>
                    <span>Lamaran</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.chat.*')]) href="{{ route('hrd.chat.index') }}">
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-5A4.5 4.5 0 0 0 2 18.5V20m7-9a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.5a4 4 0 0 1 0 7.7m2 3.3a4.5 4.5 0 0 1 3 4.3V20"/></svg>
                    <span>Inbox &amp; chat</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.accounts.*')]) href="{{ route('hrd.accounts.index') }}">
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 7 0 0 1 14 0v1m2-13h5m-2.5-2.5v5"/></svg>
                    <span>Akun kandidat</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.employees.*')]) href="{{ route('hrd.employees.index') }}">
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 7 0 0 1 14 0v1m3-12 2 2 3-4"/></svg>
                    <span>Karyawan</span>
                </a>
            </nav>

            <span class="hrd-sidebar-label hrd-sidebar-label-secondary">TAUTAN CEPAT</span>
            <nav class="hrd-sidebar-nav" aria-label="Tautan cepat">
                <a class="hrd-nav-link" href="{{ route('home') }}">
                    <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
                    <span>Lihat portal karier</span>
                </a>
            </nav>

            <div class="hrd-sidebar-account">
                <span class="hrd-avatar">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                <span class="hrd-account-copy"><strong>{{ auth()->user()->name }}</strong><small>Administrator HRD</small></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="hrd-logout" type="submit" aria-label="Keluar">
                        <svg class="premium-hrd-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        <div class="hrd-admin-main">
            <header class="hrd-topbar">
                <div>
                    <span class="hrd-topbar-eyebrow">PEOPLE &amp; CULTURE</span>
                    <p>Dashboard <span aria-hidden="true">/</span> @yield('hrd-page-title', 'Ringkasan')</p>
                </div>
                <div class="hrd-topbar-actions">
                    <span class="hrd-topbar-status"><i></i> Sistem aktif</span>
                    <span class="hrd-topbar-user">{{ str(auth()->user()->name)->before(' ') }}</span>
                </div>
            </header>

            @if (session('status'))
                <div class="flash-message hrd-flash" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->has('application'))
                <div class="flash-message flash-error hrd-flash" role="alert">{{ $errors->first('application') }}</div>
            @endif

            <main class="hrd-main-content">
                @yield('content')
            </main>
        </div>
    </div>
    @include('partials.faq-chat')
</body>
</html>
