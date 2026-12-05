@extends('layouts.app', ['title' => 'Lamaran Saya — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="candidate-app-page">
        <header class="candidate-page-heading">
            <span class="section-kicker">PERJALANAN KARIER</span>
            <h1>Lamaran saya<span class="heading-dot">.</span></h1>
            <p>Pantau kabar dari tim rekrutmen dan lanjutkan percakapanmu.</p>
            <span class="candidate-page-total">{{ $applications->total() }} lamaran tersimpan</span>
        </header>
        @if (session('status'))<div class="flash-message" role="status">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div class="form-alert" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        @if ($applications->isEmpty())
            <section class="candidate-empty-state">
                <span class="candidate-empty-icon" aria-hidden="true">✦</span>
                <h2>Belum ada lamaran</h2>
                <p>Temukan posisi yang sesuai dan kirim lamaran pertamamu.</p>
                <a class="button button-primary" href="{{ route('home') }}">Jelajahi lowongan <span aria-hidden="true">↗</span></a>
            </section>
        @else
            <div class="candidate-application-list">
                @foreach ($applications as $application)
                    @include('candidate.partials.application-card', ['application' => $application])
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $applications->links() }}</div>
        @endif
    </div>
@endsection
