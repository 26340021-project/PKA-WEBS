@extends('layouts.app', ['title' => 'Masuk — Karier PT Putra Kusuma Agung'])

@section('content')
    <section class="auth-layout">
        <div class="auth-aside">
            <span class="section-kicker section-kicker-light">SELAMAT DATANG KEMBALI</span>
            <h1>Langkah besar<br>dimulai dari sini<span>.</span></h1>
            <p>Masuk untuk melanjutkan perjalanan karier dan memantau lamaranmu.</p>
            <div class="auth-aside-mark" aria-hidden="true">PKA<span>✳</span></div>
        </div>
        <div class="auth-card">
            <span class="section-kicker">AKUN KANDIDAT</span>
            <h2>Masuk ke akunmu.</h2>
            <p class="auth-intro">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis <span aria-hidden="true">↗</span></a></p>
            @if (session('status'))
                <div class="form-alert" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="form-alert" role="alert">Periksa kembali email dan kata sandi yang kamu masukkan.</div>
            @endif
            <form method="POST" action="{{ route('login.store') }}" class="stack-form">
                @csrf
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="nama@email.com">
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
                <label class="form-label" for="password">Kata sandi</label>
                <div class="password-field">
                    <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi">
                    <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg>
                        <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
                    </button>
                </div>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
                <p class="auth-intro"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
                @if (config('services.turnstile.site_key'))
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
                @else
                    <p class="form-hint">Verifikasi keamanan belum dikonfigurasi. Silakan hubungi administrator.</p>
                @endif
                @error('cf-turnstile-response')<span class="field-error">{{ $message }}</span>@enderror
                <label class="remember-row"><input type="checkbox" name="remember" value="1"> <span>Ingat saya di perangkat ini</span></label>
                <button class="button button-primary button-full" type="submit">Masuk <span aria-hidden="true">↗</span></button>
            </form>
            <p class="auth-privacy">Dengan masuk, datamu tetap berada dalam kendali akunmu.</p>
        </div>
    </section>
    @if (config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
@endsection
