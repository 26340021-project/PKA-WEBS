@extends('layouts.app', ['title' => 'Verifikasi Email'])

@section('content')
    <section class="auth-layout">
        <div class="auth-aside">
            <span class="section-kicker section-kicker-light">VERIFIKASI AKUN</span>
            <h1>Pastikan alamat<br>emailmu valid<span>.</span></h1>
        </div>
        <div class="auth-card">
            <span class="section-kicker">EMAIL VERIFICATION</span>
            <h2>Periksa kotak masukmu.</h2>
            @if (session('status'))
                <div class="form-alert" role="status">{{ session('status') }}</div>
            @endif
            <p>Tautan verifikasi telah dikirim ke alamat email akunmu. Klik tautan tersebut untuk menyelesaikan verifikasi.</p>
            <form method="POST" action="{{ route('verification.send') }}" class="stack-form">
                @csrf
                <button class="button button-primary button-full" type="submit">Kirim ulang tautan verifikasi</button>
            </form>
        </div>
    </section>
@endsection
