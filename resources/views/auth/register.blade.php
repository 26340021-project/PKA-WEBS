@extends('layouts.app', ['title' => 'Buat Akun — Karier PT Putra Kusuma Agung'])

@section('content')
    <section class="auth-layout">
        <div class="auth-aside">
            <span class="section-kicker section-kicker-light">MULAI PERJALANANMU</span>
            <h1>Kesempatan baik<br>dimulai dengan<br><em>satu langkah.</em></h1>
            <p>Buat profil kandidat, simpan CV, dan lamar posisi yang menarik perhatianmu.</p>
            <div class="auth-aside-mark" aria-hidden="true">PKA<span>✳</span></div>
        </div>
        <div class="auth-card">
            <span class="section-kicker">GABUNG BERSAMA KAMI</span>
            <h2>Buat akun kandidat.</h2>
            <p class="auth-intro">Sudah punya akun? <a href="{{ route('login') }}">Masuk <span aria-hidden="true">↗</span></a></p>
            <form method="POST" action="{{ route('register.store') }}" class="stack-form">
                @csrf
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control" id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus placeholder="Nama sesuai identitas">
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="nama@email.com">
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
                <label class="form-label" for="password">Kata sandi</label>
                <div class="password-field">
                    <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="12" required placeholder="Minimal 12 karakter">
                    <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg>
                        <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
                    </button>
                </div>
                <span class="form-hint">Gunakan 12 karakter atau lebih, termasuk huruf besar/kecil, angka, dan simbol.</span>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
                <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
                <div class="password-field">
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required placeholder="Masukkan kembali kata sandi">
                    <button class="password-toggle" type="button" data-password-toggle aria-controls="password_confirmation" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg>
                        <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
                    </button>
                </div>
                @if (config('services.turnstile.site_key'))
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
                @else
                    <p class="form-hint">Verifikasi keamanan belum dikonfigurasi. Silakan hubungi administrator.</p>
                @endif
                @error('cf-turnstile-response')<span class="field-error">{{ $message }}</span>@enderror
                <button class="button button-primary button-full" type="submit">Buat akun <span aria-hidden="true">↗</span></button>
            </form>
            <p class="auth-privacy">Informasi tentang pemrosesan data akun dan hak privasimu tersedia di <a href="{{ route('privacy.notice') }}">pemberitahuan privasi</a>. Persetujuan untuk data profil dan dokumen diminta saat kamu mengirimkannya.</p>
        </div>
    </section>
    @if (config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
@endsection
