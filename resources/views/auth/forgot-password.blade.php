@extends('layouts.app', ['title' => 'Pemulihan Kata Sandi'])

@section('content')
    <section class="auth-layout">
        <div class="auth-aside">
            <span class="section-kicker section-kicker-light">PEMULIHAN AKUN</span>
            <h1>Kembali masuk<br>ke perjalananmu<span>.</span></h1>
        </div>
        <div class="auth-card">
            <span class="section-kicker">LUPA KATA SANDI</span>
            <h2>Atur ulang kata sandi.</h2>
            @if (session('status'))
                <div class="form-alert" role="status">{{ session('status') }}</div>
            @endif
            <form method="POST" action="{{ route('password.email') }}" class="stack-form">
                @csrf
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
                <button class="button button-primary button-full" type="submit">Kirim tautan pemulihan</button>
            </form>
            <p class="auth-intro"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
        </div>
    </section>
@endsection
