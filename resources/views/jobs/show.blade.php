@extends('layouts.app', ['title' => $careerListing->title.' — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="breadcrumb"><a href="{{ route('home') }}">Lowongan</a><span>/</span><span>{{ $careerListing->department }}</span></div>
    <section class="detail-hero">
        <div class="detail-company-mark"><img src="{{ asset('images/pka-logo.jpeg') }}" alt=""></div>
        <div class="detail-main">
            <div class="job-card-tags">
                <span class="tag tag-outline">{{ $careerListing->department }}</span>
                @if ($careerListing->is_sample)
                    <span class="tag tag-demo">Contoh lowongan</span>
                @endif
            </div>
            <h1>{{ $careerListing->title }}</h1>
            <p>PT Putra Kusuma Agung <span>·</span> {{ $careerListing->location }}</p>
            <div class="detail-meta">
                <span>{{ $careerListing->employment_type }}</span>
                <span>{{ $careerListing->workplace_mode }}</span>
                @if ($careerListing->deadline)
                    <span>Batas: {{ $careerListing->deadline->translatedFormat('d F Y') }}</span>
                @endif
            </div>
        </div>
        @if ($careerListing->is_sample)
            <div class="demo-notice detail-notice"><span aria-hidden="true">ⓘ</span><p>Ini posisi demonstrasi dan belum dikonfirmasi sebagai lowongan resmi.</p></div>
        @endif
    </section>

    <div class="detail-layout">
        <article class="detail-content">
            @if ($careerListing->image_path)
                <figure class="detail-poster">
                    <img src="{{ asset($careerListing->image_path) }}" alt="Poster lowongan {{ $careerListing->title }}" loading="lazy">
                    <figcaption>Poster informasi lowongan; keterangan lengkap tersedia di bawah.</figcaption>
                </figure>
            @endif
            <section class="content-block">
                <span class="section-kicker">TENTANG PERAN INI</span>
                <h2>Peran yang memberi dampak.</h2>
                <p class="detail-description">{{ $careerListing->description }}</p>
            </section>
            <section class="content-block">
                <span class="section-kicker">KUALIFIKASI</span>
                <h2>Yang kami cari.</h2>
                <ul class="check-list">
                    @foreach ($careerListing->requirements as $requirement)
                        <li><span aria-hidden="true">↗</span>{{ $requirement }}</li>
                    @endforeach
                </ul>
            </section>
            <section class="content-block">
                <span class="section-kicker">TANGGUNG JAWAB</span>
                <h2>Yang akan kamu kerjakan.</h2>
                <ul class="check-list">
                    @foreach ($careerListing->responsibilities as $responsibility)
                        <li><span aria-hidden="true">↗</span>{{ $responsibility }}</li>
                    @endforeach
                </ul>
            </section>
            <section class="content-block match-block">
                <div>
                    <span class="section-kicker">FIT CHECK</span>
                    <h2>Lihat kecocokan keahlianmu.</h2>
                    <p>Pencocokan kata kunci menggunakan keahlian yang kamu tulis di profil dan persyaratan posisi ini.</p>
                </div>
                @auth
                    @if (auth()->user()->role === 'candidate' && auth()->user()->candidateProfile?->privacy_consent_at)
                        <button class="button button-dark" type="button" data-match-button data-url="{{ route('jobs.match', $careerListing) }}">Cek kecocokan <span aria-hidden="true">✳</span></button>
                        <div class="match-result" data-match-result aria-live="polite"></div>
                    @elseif (auth()->user()->role === 'employee')
                        <p>Fitur pencocokan tersedia untuk akun pelamar.</p>
                    @else
                        <a class="button button-dark" href="{{ route('profile.edit') }}">Lengkapi profil &amp; persetujuan <span aria-hidden="true">↗</span></a>
                    @endif
                @else
                    <a class="button button-dark" href="{{ route('login', ['redirect' => request()->fullUrl()]) }}">Masuk untuk cek kecocokan <span aria-hidden="true">↗</span></a>
                @endauth
            </section>
        </article>

        <aside class="apply-card">
            <div class="apply-card-head">
                <span class="section-kicker">LAMAR POSISI</span>
                <div class="apply-count"><span>{{ $careerListing->applications_count }}</span> kandidat telah melamar</div>
            </div>
            @if ($careerListing->salary_min || $careerListing->salary_max)
                <p class="salary-range">Rp {{ number_format($careerListing->salary_min ?? 0, 0, ',', '.') }} – {{ number_format($careerListing->salary_max ?? 0, 0, ',', '.') }} <small>/ bulan</small></p>
            @else
                <p class="salary-range">UMK SEMARANG <small>Besaran upah mengikuti UMK Kota Semarang yang berlaku pada tahun berjalan dan dapat berubah sesuai penetapan pemerintah.</small></p>
            @endif
            <div class="apply-divider"></div>
            @auth
                @if (auth()->user()->role !== 'candidate')
                    <p class="apply-login-copy">Pengiriman lamaran hanya tersedia untuk akun pelamar.</p>
                @elseif ($hasApplied)
                    <div class="applied-state"><span aria-hidden="true">✓</span> Lamaran sudah dikirim</div>
                    <a class="button button-outline button-full" href="{{ route('dashboard') }}">Lihat dashboard <span aria-hidden="true">↗</span></a>
                @else
                    @if (! $profile?->cv_file_path)
                        <div class="inline-note">Lengkapi profil dan unggah CV PDF sebelum melamar.</div>
                        <a class="button button-primary button-full" href="{{ route('profile.edit') }}">Lengkapi profil <span aria-hidden="true">↗</span></a>
                    @else
                        <form method="POST" action="{{ route('jobs.apply', $careerListing) }}">
                            @csrf
                            <label class="form-label" for="cover_letter">Pesan untuk tim rekrutmen</label>
                            <textarea class="form-control cover-letter" id="cover_letter" name="cover_letter" minlength="30" maxlength="3000" required placeholder="Ceritakan secara singkat alasan kamu tertarik dan pengalaman yang relevan.">{{ old('cover_letter') }}</textarea>
                            @error('cover_letter')<span class="field-error">{{ $message }}</span>@enderror
                            <input type="hidden" name="privacy_notice_version" value="{{ \App\Models\CandidateProfile::PRIVACY_NOTICE_VERSION }}">
                            <aside class="privacy-consent-notice">
                                <p>CV, pesan lamaran, serta data profil dan dokumen yang pernah kamu kirim akan diterima HRD untuk proses seleksi. Lihat <a href="{{ route('privacy.notice') }}">pemberitahuan privasi</a> untuk tujuan, retensi, dan hakmu.</p>
                                <label class="privacy-consent-check">
                                    <input type="checkbox" name="privacy_consent" value="1" @checked(old('privacy_consent')) required>
                                    <span>Saya telah membaca pemberitahuan privasi dan menyetujui pemrosesan CV, pesan lamaran, data profil, dan dokumen saya untuk rekrutmen.</span>
                                </label>
                            </aside>
                            @error('privacy_consent')<span class="field-error">{{ $message }}</span>@enderror
                            <small class="form-hint">CV yang digunakan: <a href="{{ route('profile.cv') }}">CV tersimpan ↗</a></small>
                            <button class="button button-primary button-full" type="submit">Kirim lamaran <span aria-hidden="true">↗</span></button>
                        </form>
                    @endif
                @endif
            @else
                <p class="apply-login-copy">Masuk atau buat akun kandidat untuk mengirim lamaran.</p>
                <a class="button button-primary button-full" href="{{ route('register') }}">Buat akun &amp; lamar <span aria-hidden="true">↗</span></a>
                <a class="apply-login-link" href="{{ route('login') }}">Sudah punya akun? Masuk</a>
            @endauth
            <p class="privacy-note"><span aria-hidden="true">▣</span> Informasi profil dan CV hanya dapat diakses melalui akunmu.</p>
        </aside>
    </div>

    @if ($relatedListings->isNotEmpty())
        <section class="related-section">
            <div class="section-heading"><div><span class="section-kicker">JELAJAHI LAGI</span><h2>Posisi serupa<span class="heading-dot">.</span></h2></div></div>
            <div class="related-list">
                @foreach ($relatedListings as $related)
                    <a class="related-item" href="{{ route('jobs.show', $related) }}"><span>{{ $related->department }}</span><strong>{{ $related->title }}</strong><span>{{ $related->employment_type }} <b>↗</b></span></a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
