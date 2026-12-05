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
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/chart.webp') }}" alt="" aria-hidden="true">
                    <span>Ringkasan</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.listings.*')]) href="{{ route('hrd.listings.index') }}">
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/bag.webp') }}" alt="" aria-hidden="true">
                    <span>Lowongan</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.applications.*')]) href="{{ route('hrd.applications.index') }}">
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/file-text.webp') }}" alt="" aria-hidden="true">
                    <span>Lamaran</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.chat.*')]) href="{{ route('hrd.chat.index') }}">
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/chat-bubble.webp') }}" alt="" aria-hidden="true">
                    <span>Inbox &amp; chat</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.accounts.*')]) href="{{ route('hrd.accounts.index') }}">
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/boy.webp') }}" alt="" aria-hidden="true">
                    <span>Akun kandidat</span>
                </a>
                <a @class(['hrd-nav-link', 'is-active' => request()->routeIs('hrd.employees.*')]) href="{{ route('hrd.employees.index') }}">
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/medal.webp') }}" alt="" aria-hidden="true">
                    <span>Karyawan</span>
                </a>
            </nav>

            <span class="hrd-sidebar-label hrd-sidebar-label-secondary">TAUTAN CEPAT</span>
            <nav class="hrd-sidebar-nav" aria-label="Tautan cepat">
                <a class="hrd-nav-link" href="{{ route('home') }}">
                    <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/chart.webp') }}" alt="" aria-hidden="true">
                    <span>Lihat portal karier</span>
                </a>
            </nav>

            <div class="hrd-sidebar-account">
                <span class="hrd-avatar">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                <span class="hrd-account-copy"><strong>{{ auth()->user()->name }}</strong><small>Administrator HRD</small></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="hrd-logout" type="submit" aria-label="Keluar">
                        <img class="premium-hrd-icon" src="{{ asset('images/3d-icons/shield.webp') }}" alt="" aria-hidden="true">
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
