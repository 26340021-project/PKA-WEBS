@extends('layouts.app', ['title' => 'Atur Ulang Kata Sandi'])

@section('content')
    <section class="auth-layout">
        <div class="auth-aside">
            <span class="section-kicker section-kicker-light">KEAMANAN AKUN</span>
            <h1>Buat kata sandi baru<span>.</span></h1>
        </div>
        <div class="auth-card">
            <span class="section-kicker">ATUR ULANG</span>
            <h2>Kata sandi baru.</h2>
            <form method="POST" action="{{ route('password.update') }}" class="stack-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
                <label class="form-label" for="password">Kata sandi baru</label>
                <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
                <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                <button class="button button-primary button-full" type="submit">Perbarui kata sandi</button>
            </form>
        </div>
    </section>
@endsection
