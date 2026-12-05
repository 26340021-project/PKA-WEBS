@extends('layouts.app', ['title' => 'Dashboard Kandidat — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="candidate-dashboard">
        <header class="candidate-mobile-header">
            <div><span class="section-kicker">RUANG KARIERMU</span><h1>Halo, {{ str($user->name)->before(' ') }}<span class="heading-dot">.</span></h1><p>Siap melangkah ke peluang berikutnya?</p></div>
            <a class="candidate-header-search" href="{{ route('home') }}" aria-label="Cari lowongan"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg></a>
        </header>
        @if ($errors->any())
            <div class="form-alert" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <section class="candidate-profile-card candidate-panel" aria-labelledby="candidate-profile-card-title">
            <div class="candidate-profile-card-main">
                @if ($hasStoredPhoto)
                    <img class="candidate-dashboard-photo" style="object-position: {{ $profile?->photo_position_x ?? 50 }}% {{ $profile?->photo_position_y ?? 50 }}%" src="{{ route('profile.photo') }}" alt="Foto {{ $user->name }}">
                @else
                    <span class="candidate-dashboard-photo candidate-dashboard-initial" aria-hidden="true">{{ str($user->name)->substr(0, 1)->upper() }}</span>
                @endif
                <div class="candidate-profile-card-identity">
                    <span class="candidate-profile-eyebrow">PROFIL SAYA</span>
                    <h2 id="candidate-profile-card-title">{{ $user->name }}</h2>
                    <p>{{ $profile?->headline ?: 'Pelamar' }}</p>
                </div>
                <span @class(['candidate-profile-state', 'is-complete' => $isProfileComplete])>
                    {{ $isProfileComplete ? '✓ Profil lengkap' : 'Profil '.$profileCompletionPercent.'%' }}
                </span>
            </div>
            <div class="candidate-profile-card-details">
                <div><span>DOMISILI</span><strong>{{ $profile?->location ?: 'Lengkapi profil' }}</strong></div>
                <div><span>PENDIDIKAN</span><strong>{{ $profile?->last_education ?: 'Lengkapi profil' }}</strong></div>
                <div class="candidate-profile-card-cv">
                    <span>CV</span>
                    @if ($hasStoredCv)
                        <strong><a href="{{ route('profile.cv') }}" target="_blank" rel="noopener">CV tersimpan · Lihat / cetak ↗</a></strong>
                    @else
                        <strong>Belum diunggah</strong>
                    @endif
                </div>
            </div>
            @if ($isProfileComplete)
                <div class="candidate-profile-complete" role="status"><span aria-hidden="true">✓</span><p>Profil lengkap. Kamu siap melamar posisi yang sesuai.</p></div>
            @else
                <div class="candidate-profile-completion">
                    <div class="candidate-completion-heading">
                        <div><strong>Lengkapi profilmu</strong><span>{{ count($missingProfileItems) }} informasi lagi untuk memperkuat lamaranmu.</span></div>
                        <span>{{ $profileCompletionPercent }}<small>%</small></span>
                    </div>
                    <div class="candidate-completion-track" role="progressbar" aria-label="Kelengkapan profil" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $profileCompletionPercent }}"><span style="width: {{ $profileCompletionPercent }}%"></span></div>
                    <div class="candidate-progress-footer"><p class="candidate-completion-missing">Berikutnya: {{ implode(' · ', array_slice(array_column($missingProfileItems, 'label'), 0, 3)) }}</p><a href="{{ route('profile.edit') }}">Lanjutkan <span aria-hidden="true">→</span></a></div>
                </div>
            @endif
        </section>
        <section class="dashboard-stats candidate-stats">
            <a class="candidate-stat-tile" href="{{ route('candidate.applications') }}"><span class="candidate-stat-icon is-blue"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h11a2 2 0 0 1 2 2v14H7a3 3 0 0 1-3-3V6a2 2 0 0 1 2-2h2Zm0 0v13m4-8h5m-5 4h5"/></svg></span><span><small>LAMARAN AKTIF</small><strong>{{ $applicationCount }}</strong><em>Lihat semua <b>→</b></em></span></a>
            <a class="candidate-stat-tile" href="{{ route('candidate.recommendations') }}"><span class="candidate-stat-icon is-violet"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/></svg></span><span><small>REKOMENDASI</small><strong>{{ $recommendationCount }}</strong><em>Posisi cocok <b>→</b></em></span></a>
        </section>
        @if ($recommendations->isNotEmpty())
            <section class="dashboard-section candidate-panel candidate-dashboard-section">
                <div class="section-heading candidate-section-heading">
                    <div><span class="section-kicker">DIPILIH UNTUKMU</span><h2>Posisi yang cocok untukmu</h2></div>
                    <a class="text-link" href="{{ route('candidate.recommendations') }}">Semua <span aria-hidden="true">→</span></a>
                </div>
                <div class="candidate-dashboard-recommendations">
                    @foreach ($recommendations->take(2) as $recommendation)
                        <a class="candidate-dashboard-rec" href="{{ route('jobs.show', $recommendation->careerListing) }}">
                            <span class="candidate-rec-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/></svg></span>
                            <span class="candidate-dashboard-rec-copy"><small>{{ $recommendation->careerListing->department }} · {{ $recommendation->careerListing->location }}</small><strong>{{ $recommendation->careerListing->title }}</strong><em>{{ count($recommendation->matched_skills ?? []) }} dari {{ $recommendation->required_count }} keahlian cocok</em></span>
                            <span class="candidate-dashboard-rec-score">{{ $recommendation->match_score }}% cocok</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="dashboard-section candidate-panel candidate-dashboard-section">
            <div class="section-heading candidate-section-heading">
                <div><span class="section-kicker">PROGRES KARIER</span><h2>Lamaran terbaru</h2></div>
                <a class="text-link" href="{{ route('candidate.applications') }}">Lihat semua <span aria-hidden="true">→</span></a>
            </div>
            @if ($applications->isEmpty())
                <div class="empty-state empty-dashboard candidate-empty">
                    <span class="empty-icon" aria-hidden="true">✳</span>
                    <h3>Belum ada lamaran, {{ str($user->name)->before(' ') }}.</h3>
                    <p>Jelajahi lowongan yang sesuai dengan minat dan pengalamanmu.</p>
                    <a class="button button-primary" href="{{ route('home') }}">Jelajahi posisi <span aria-hidden="true">↗</span></a>
                </div>
            @else
                <div class="application-list candidate-applications candidate-dashboard-applications">
                    @foreach ($applications as $application)
                        @include('candidate.partials.application-card', ['application' => $application, 'showMessages' => false])
                    @endforeach
                </div>
            @endif
        </section>
        <section class="candidate-discover-card">
            <span class="candidate-discover-icon" aria-hidden="true">✦</span>
            <div><strong>Temukan langkah berikutnya</strong><p>Jelajahi peluang yang sesuai dengan keahlianmu.</p></div>
            <a href="{{ route('home') }}" aria-label="Jelajahi lowongan">→</a>
        </section>
    </div>
@endsection
