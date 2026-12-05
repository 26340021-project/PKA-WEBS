<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Karier PT Putra Kusuma Agung' }}</title>
    <link rel="icon" href="{{ asset('images/pka-logo.jpeg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body @class(['candidate-app-shell' => auth()->check() && auth()->user()->role === 'candidate'])>
    <div class="page-shell">
        <header class="site-header">
            <a class="brand" href="{{ route('home') }}" aria-label="Beranda karier PT Putra Kusuma Agung">
                <img src="{{ asset('images/pka-logo.jpeg') }}" alt="Logo PT Putra Kusuma Agung">
                <span class="brand-copy">
                    <strong>PUTRA KUSUMA AGUNG</strong>
                    <small>CAREER PORTAL <span>·</span> SEMARANG</small>
                </span>
            </a>
            <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" data-menu-toggle>
                <span></span><span></span><span></span>
            </button>
            <nav class="main-nav" data-menu>
                <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home') || request()->routeIs('jobs.*')])>Jelajahi lowongan</a>
                @auth
                    @if (auth()->user()->role === 'hrd')
                        <a href="{{ route('hrd.dashboard') }}" @class(['is-active' => request()->routeIs('hrd.*')])>Dashboard HRD</a>
                    @elseif (auth()->user()->role === 'employee')
                        <a href="{{ route('employee.dashboard') }}" @class(['is-active' => request()->routeIs('employee.*')])>Absensi &amp; Kontrak</a>
                    @else
                        <a href="{{ route('dashboard') }}" @class(['is-active' => request()->routeIs('dashboard')])>Dashboard</a>
                        <a href="{{ route('profile.edit') }}" @class(['is-active' => request()->routeIs('profile.*')])>Profil &amp; CV</a>
                    @endif
                    @if (auth()->user()->role !== 'candidate')
                        <span class="nav-user">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="button button-outline button-small" type="submit">Keluar</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" @class(['is-active' => request()->routeIs('login')])>Masuk</a>
                    <a class="button button-primary button-small" href="{{ route('register') }}">Buat akun <span aria-hidden="true">↗</span></a>
                @endauth
            </nav>
        </header>

        @if (session('status'))
            <div class="flash-message" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->has('application'))
            <div class="flash-message flash-error" role="alert">{{ $errors->first('application') }}</div>
        @endif

        <main>
            @yield('content')
        </main>

        <footer class="site-footer">
            <section class="footer-location" aria-labelledby="footer-location-title">
                <div class="footer-location-copy">
                    <span class="section-kicker">LOKASI KAMI</span>
                    <h2 id="footer-location-title">PT PUTRA KUSUMA AGUNG SEMARANG.</h2>
                    <p class="footer-address">Jl. Cakrawala Gg. Tengah No. 4, Gisikdrono, Kec. Semarang Barat, Kota Semarang, Jawa Tengah 50149</p>
                    <a class="button button-dark footer-directions" href="https://maps.app.goo.gl/PGaubjDnJkHfxUYK9" target="_blank" rel="noopener noreferrer">
                        Buka petunjuk arah <span aria-hidden="true">↗</span>
                    </a>
                    <span class="footer-location-note">Peta menunjukkan lokasi berdasarkan alamat kantor. Buka Google Maps untuk navigasi.</span>
                </div>
                <div class="footer-map-scene">
                    <div class="footer-map-frame">
                        <iframe
                            src="https://www.google.com/maps?q=-6.9813218%2C110.386947&z=16&output=embed"
                            title="Peta lokasi PT Putra Kusuma Agung di Gisikdrono, Semarang"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen>
                        </iframe>
                        <span class="footer-map-label"><i aria-hidden="true"></i> PKA <span>·</span> SEMARANG</span>
                    </div>
                </div>
            </section>
           
        </footer>
    </div>
    @auth
        @if (auth()->user()->role === 'candidate')
            <nav class="candidate-bottom-nav" aria-label="Navigasi kandidat">
                <a @class(['candidate-bottom-nav-item', 'is-active' => request()->routeIs('dashboard')]) href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg><span>Beranda</span>
                </a>
                <a @class(['candidate-bottom-nav-item', 'is-active' => request()->routeIs('candidate.applications')]) href="{{ route('candidate.applications') }}" @if (request()->routeIs('candidate.applications')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h11a2 2 0 0 1 2 2v14H7a3 3 0 0 1-3-3V6a2 2 0 0 1 2-2h2Zm0 0v13m4-8h5m-5 4h5"/></svg><span>Lamaran</span>
                </a>
                <a @class(['candidate-bottom-nav-item', 'is-active' => request()->routeIs('candidate.recommendations')]) href="{{ route('candidate.recommendations') }}" @if (request()->routeIs('candidate.recommendations')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Zm7 12 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z"/></svg><span>Untukmu</span>
                </a>
                <a @class(['candidate-bottom-nav-item', 'is-active' => request()->routeIs('profile.*')]) href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>Profil</span>
                </a>
            </nav>
        @endif
    @endauth
    @auth
        @if (auth()->user()->role === 'candidate')
            <div class="candidate-loading-layer" data-candidate-loading hidden aria-hidden="true">
                <div class="candidate-loading-card" role="status" aria-live="polite">
                    <span class="candidate-loading-spinner" aria-hidden="true"></span>
                    <strong data-candidate-loading-label>Memuat halaman...</strong>
                    <span class="candidate-loading-caption" data-candidate-loading-caption>Mohon tunggu sebentar</span>
                    <span class="candidate-loading-progress"><span data-candidate-loading-progress></span></span>
                </div>
            </div>
        @endif
    @endauth
    @include('partials.faq-chat')
</body>
</html>
