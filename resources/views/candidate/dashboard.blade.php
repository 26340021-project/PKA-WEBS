@extends('layouts.app', ['title' => 'Dashboard Kandidat — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="candidate-dashboard">
        <section class="dashboard-welcome candidate-welcome">
            <div class="candidate-welcome-copy">
                <span class="section-kicker">DASHBOARD KANDIDAT</span>
                <h1>Halo, {{ str($user->name)->before(' ') }}<span class="heading-dot">.</span></h1>
                <p>Perjalanan berikutnya dimulai dari sini. Pantau progres dan temukan peluangmu.</p>
                <a class="button button-dark candidate-profile-cta" href="{{ route('profile.edit') }}">Edit profil &amp; CV <span aria-hidden="true">↗</span></a>
            </div>
            <div class="candidate-welcome-art" aria-hidden="true">
                <span class="candidate-art-orbit candidate-art-orbit-one"></span>
                <span class="candidate-art-orbit candidate-art-orbit-two"></span>
                <span class="candidate-art-sphere"></span>
                <span class="candidate-art-tile"></span>
                <span class="candidate-art-spark candidate-art-spark-one">✳</span>
                <span class="candidate-art-spark candidate-art-spark-two">✦</span>
            </div>
        </section>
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
                    <span class="section-kicker">PROFIL SAYA</span>
                    <h2 id="candidate-profile-card-title">{{ $user->name }}</h2>
                    <p>{{ $profile?->headline ?: 'Pelamar' }}</p>
                </div>
                <span @class(['candidate-profile-state', 'is-complete' => $isProfileComplete])>
                    {{ $isProfileComplete ? '✓ Profil lengkap' : 'Profil '.$profileCompletionPercent.'%' }}
                </span>
            </div>
            <div class="candidate-profile-card-details">
                <div><span>Email</span><strong>{{ $user->email }}</strong></div>
                <div><span>Nomor telepon</span><strong>{{ $profile?->phone ?: 'Belum diisi' }}</strong></div>
                <div><span>Domisili</span><strong>{{ $profile?->location ?: 'Belum diisi' }}</strong></div>
                <div><span>Pendidikan terakhir</span><strong>{{ $profile?->last_education ?: 'Belum diisi' }}</strong></div>
                <div class="candidate-profile-card-cv">
                    <span>Dokumen CV</span>
                    @if ($hasStoredCv)
                        <strong><a href="{{ route('profile.cv') }}" target="_blank" rel="noopener">CV tersimpan · Lihat / cetak ↗</a></strong>
                    @else
                        <strong>Belum diunggah</strong>
                    @endif
                </div>
            </div>
            @if ($isProfileComplete)
                <div class="candidate-profile-complete" role="status"><span aria-hidden="true">✓</span><p>Data profilmu sudah lengkap. Kamu siap melamar posisi yang sesuai.</p></div>
            @else
                <div class="candidate-profile-completion">
                    <div class="candidate-completion-heading">
                        <div><strong>Lengkapi profilmu</strong><span>Tambahkan informasi berikut agar tim rekrutmen mengenalmu lebih baik.</span></div>
                        <span>{{ $profileCompletionPercent }}%</span>
                    </div>
                    <div class="candidate-completion-track" role="progressbar" aria-label="Kelengkapan profil" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $profileCompletionPercent }}"><span style="width: {{ $profileCompletionPercent }}%"></span></div>
                    <p class="candidate-completion-missing">{{ implode(' · ', array_column($missingProfileItems, 'label')) }}</p>
                    <a class="button button-outline button-small" href="{{ route('profile.edit') }}">Lengkapi profil <span aria-hidden="true">↗</span></a>
                </div>
            @endif
        </section>
        <section class="dashboard-stats candidate-stats">
            <article class="stat-card candidate-stat-card"><span class="stat-icon">↗</span><span class="stat-label">TOTAL LAMARAN</span><strong>{{ $applications->total() }}</strong><small>posisi yang kamu lamar</small></article>
            <article class="stat-card candidate-stat-card"><span class="stat-icon">◈</span><span class="stat-label">PROFIL KANDIDAT</span><strong>{{ $user->candidateProfile ? 'Aktif' : 'Belum' }}</strong><small>{{ $hasStoredCv ? 'CV sudah tersimpan' : 'Tambahkan CV untuk melamar' }}</small></article>
            <article class="stat-card stat-card-accent candidate-stat-card"><span class="stat-icon">✳</span><span class="stat-label">LANGKAH BERIKUTNYA</span><strong>Jelajahi</strong><small>temukan posisi yang sesuai</small><a href="{{ route('home') }}">Lihat lowongan ↗</a></article>
        </section>
        @if ($recommendations->isNotEmpty())
            <section class="dashboard-section recommendation-section candidate-panel">
                <div class="section-heading candidate-section-heading">
                    <div><span class="section-kicker">REKOMENDASI TERSIMPAN</span><h2>Posisi yang cocok untukmu<span class="heading-dot">.</span></h2></div>
                    <span class="result-count">Hasil pencocokan keahlian</span>
                </div>
                <div class="recommendation-list candidate-recommendations">
                    @foreach ($recommendations as $recommendation)
                        <article class="recommendation-card candidate-recommendation">
                            <div class="candidate-recommendation-copy">
                                <span class="section-kicker">{{ $recommendation->careerListing->department }} · {{ $recommendation->careerListing->location }}</span>
                                <h3><a href="{{ route('jobs.show', $recommendation->careerListing) }}">{{ $recommendation->careerListing->title }}</a></h3>
                                <p>{{ count($recommendation->matched_skills) }} dari {{ $recommendation->required_count }} keahlian cocok · Diperbarui {{ $recommendation->updated_at->translatedFormat('d M Y') }}</p>
                            </div>
                            <div class="candidate-match-score">
                                <strong>{{ $recommendation->match_score }}% cocok</strong>
                                <span class="candidate-match-track" aria-hidden="true"><span style="width: {{ $recommendation->match_score }}%"></span></span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        <section class="dashboard-section candidate-panel">
            <div class="section-heading candidate-section-heading">
                <div><span class="section-kicker">PROGRES KARIER</span><h2>Lamaranmu<span class="heading-dot">.</span></h2></div>
                <a class="text-link" href="{{ route('home') }}">Jelajahi lowongan <span aria-hidden="true">↗</span></a>
            </div>
            @if ($applications->isEmpty())
                <div class="empty-state empty-dashboard candidate-empty">
                    <span class="empty-icon" aria-hidden="true">✳</span>
                    <h3>Belum ada lamaran, {{ str($user->name)->before(' ') }}.</h3>
                    <p>Jelajahi lowongan yang sesuai dengan minat dan pengalamanmu.</p>
                    <a class="button button-primary" href="{{ route('home') }}">Jelajahi posisi <span aria-hidden="true">↗</span></a>
                </div>
            @else
                <div class="application-list candidate-applications">
                    @foreach ($applications as $application)
                        <article class="application-row candidate-application">
                            <div class="job-monogram">{{ str($application->careerListing->department)->substr(0, 1)->upper() }}</div>
                            <div class="application-title candidate-application-title">
                                <span>{{ $application->careerListing->department }} <span>·</span> {{ $application->careerListing->location }}</span>
                                <h3><a href="{{ route('jobs.show', $application->careerListing) }}">{{ $application->careerListing->title }}</a></h3>
                                <small>Dikirim {{ $application->created_at->translatedFormat('d F Y') }}</small>
                            </div>
                            <span @class(['status-pill', 'status-review' => $application->status === 'under_review', 'status-shortlisted' => $application->status === 'shortlisted', 'status-rejected' => $application->status === 'rejected'])>
                                {{ ['submitted' => 'Terkirim', 'under_review' => 'Sedang ditinjau', 'in_process' => 'Sedang diproses', 'shortlisted' => 'Tahap berikutnya', 'accepted' => 'Diterima', 'rejected' => 'Belum sesuai'][$application->status] ?? 'Terkirim' }}
                            </span>
                            <div class="application-chat candidate-application-chat">
                                <strong>Pesan dengan HRD</strong>
                                <div class="application-chat-messages" aria-live="polite">
                                    @forelse ($application->messages as $message)
                                        <p>
                                            <b>{{ $message->sender_id === auth()->id() ? 'Anda' : 'HRD' }}</b>
                                            <span>{{ $message->body }}</span>
                                            <small>{{ $message->created_at->translatedFormat('d M Y, H:i') }}</small>
                                        </p>
                                    @empty
                                        <p class="application-chat-empty">Belum ada pesan. Anda dapat menghubungi HRD melalui formulir ini.</p>
                                    @endforelse
                                </div>
                                <form method="POST" action="{{ route('applications.messages.store', $application) }}">
                                    @csrf
                                    <label class="visually-hidden" for="candidate-message-{{ $application->id }}">Pesan untuk HRD</label>
                                    <textarea class="form-control" id="candidate-message-{{ $application->id }}" name="body" rows="2" maxlength="2000" required placeholder="Tulis pesan untuk HRD..."></textarea>
                                    <button class="button button-outline button-small" type="submit">Kirim pesan</button>
                                </form>
                            </div>
                            <a class="row-arrow candidate-row-arrow" href="{{ route('jobs.show', $application->careerListing) }}" aria-label="Lihat posisi">↗</a>
                        </article>
                    @endforeach
                </div>
                <div class="pagination-wrap">{{ $applications->links() }}</div>
            @endif
        </section>
    </div>
@endsection
