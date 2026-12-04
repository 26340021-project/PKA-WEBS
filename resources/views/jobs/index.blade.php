@extends('layouts.app', ['title' => 'Karier PT Putra Kusuma Agung — Temukan Pekerjaanmu'])

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <div class="eyebrow eyebrow-light"><span class="live-dot"></span> PORTAL KARIER <span class="eyebrow-separator">/</span> SEMARANG</div>
            <h1>Temukan ruang<br>untuk <em>bertumbuh.</em></h1>
            <p>Mulai langkah karier berikutnya bersama PT Putra Kusuma Agung. Temukan peran yang sesuai dengan keahlian dan ambisimu.</p>
            <div class="hero-actions">
                <a class="button button-white" href="#lowongan">Lihat lowongan <span aria-hidden="true">↓</span></a>
                <span class="hero-caption"><span class="sparkle" aria-hidden="true">✳</span> Peluang baru, masa depan baru</span>
            </div>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="globe-orbit globe-orbit-one"></div>
            <div class="globe-orbit globe-orbit-two"></div>
            <svg class="earth-globe" viewBox="0 0 320 320" role="presentation">
                <defs>
                    <radialGradient id="earth-ocean" cx="34%" cy="28%" r="74%">
                        <stop offset="0%" stop-color="#3787a1"/>
                        <stop offset="64%" stop-color="#17546e"/>
                        <stop offset="100%" stop-color="#102c45"/>
                    </radialGradient>
                    <linearGradient id="earth-land" x1="0%" y1="0%" x2="95%" y2="100%">
                        <stop offset="0%" stop-color="#ffe89a"/>
                        <stop offset="100%" stop-color="#e6ae38"/>
                    </linearGradient>
                    <radialGradient id="earth-shade" cx="30%" cy="24%" r="78%">
                        <stop offset="36%" stop-color="#091f36" stop-opacity="0"/>
                        <stop offset="100%" stop-color="#09172f" stop-opacity=".58"/>
                    </radialGradient>
                    <clipPath id="earth-clip">
                        <circle cx="160" cy="160" r="144"/>
                    </clipPath>
                </defs>
                <circle class="earth-sphere" cx="160" cy="160" r="145" fill="url(#earth-ocean)"/>
                <g clip-path="url(#earth-clip)">
                    <g class="globe-world">
                        <path class="earth-continent" d="M37 73 47 57 66 53 76 41 96 48 104 62 120 62 129 75 119 89 106 91 101 106 88 114 83 130 68 135 63 151 51 149 42 129 33 120 29 99 34 85Z"/>
                        <path class="earth-continent" d="m88 149 14 8 8 20-6 15 7 15-8 19-9 10-5 23-11 20-10-12 3-20-10-20 1-24-9-17 8-20 13-7Z"/>
                        <path class="earth-continent" d="m140 67 15-13 22-4 18 10 16-2 14 8 22-1 16 12-6 13-15-2-12 12-18 3-7 12-17-1-12 11-16-5-7-15-19-4-10-12 4-10-12-5Z"/>
                        <path class="earth-continent" d="m155 125 15-12 18 4 14 12 7 16-4 19-12 12-6 17-13 16-14-6-4-16-13-15 2-17-8-13 5-13Z"/>
                        <path class="earth-continent" d="m216 164 21-8 17 5 10 15-8 12-18-1-9 10-18-5-5-12Z"/>
                        <path class="earth-continent" d="m252 214 20-9 19 5 13 13-9 15-22 4-14-8Z"/>
                        <path class="earth-continent" d="m113 51 8-9 11 4 3 12-9 8-10-3Z"/>
                    </g>
                    <ellipse class="earth-latitude" cx="160" cy="160" rx="143" ry="53"/>
                    <ellipse class="earth-latitude earth-latitude-two" cx="160" cy="160" rx="143" ry="103"/>
                    <path class="earth-shading" d="M16 16h288v288H16z" fill="url(#earth-shade)"/>
                </g>
                <circle class="earth-rim" cx="160" cy="160" r="144"/>
                <ellipse class="earth-meridian" cx="160" cy="160" rx="56" ry="144"/>
            </svg>
            <span class="earth-label"><span></span> PK AGUNG <i>·</i> INDONESIA</span>
            <span class="earth-star earth-star-one" aria-hidden="true">✦</span>
            <span class="earth-star earth-star-two" aria-hidden="true">✳</span>
        </div>
        <div class="hero-bottom">
            <span>PT PUTRA KUSUMA AGUNG</span>
            <span>GROW WITH PURPOSE <b>↗</b></span>
        </div>
    </section>

    <section class="search-panel" aria-label="Cari lowongan pekerjaan">
        <div class="search-heading">
            <div>
                <span class="section-kicker">CARI PELUANG</span>
                <h2>Mulai dari yang kamu cari.</h2>
            </div>
            <span class="search-index">01 <i>/ 03</i></span>
        </div>
        <form class="job-search" method="GET" action="{{ route('home') }}">
            <label class="search-field">
                <span class="field-icon" aria-hidden="true">⌕</span>
                <span class="visually-hidden">Posisi atau kata kunci</span>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Posisi, keahlian, atau kata kunci">
            </label>
            <label class="search-select">
                <span class="field-icon" aria-hidden="true">⌖</span>
                <span class="visually-hidden">Lokasi kerja</span>
                <select name="department">
                    <option value="">Semua divisi</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department }}" @selected(($filters['department'] ?? '') === $department)>{{ $department }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-dark" type="submit">Cari pekerjaan <span aria-hidden="true">↗</span></button>
        </form>
        <div class="popular-searches">
            <span>POPULER</span>
            <a href="{{ route('home', ['q' => 'farmasi']) }}">Farmasi</a>
            <a href="{{ route('home', ['q' => 'administrasi']) }}">Administrasi</a>
            <a href="{{ route('home', ['q' => 'mebel']) }}">Produksi mebel</a>
        </div>
    </section>

    <section class="jobs-section" id="lowongan">
        <div class="section-heading">
            <div>
                <span class="section-kicker">PELUANG UNTUKMU</span>
                <h2>Posisi yang sedang dibuka<span class="heading-dot">.</span></h2>
            </div>
            <span class="result-count">{{ $listings->total() }} posisi tersedia</span>
        </div>

        @if ($sampleListings)
            <div class="demo-notice">
                <span aria-hidden="true">ⓘ</span>
                <p><strong>Konten demonstrasi.</strong> Posisi di bawah adalah contoh untuk pratinjau website, bukan lowongan resmi terverifikasi. Ganti dengan informasi rekrutmen yang telah disetujui sebelum situs dipublikasikan.</p>
            </div>
        @endif

        <div class="filter-row">
            <a class="filter-chip {{ empty($filters['type'] ?? null) ? 'is-selected' : '' }}" href="{{ route('home', request()->except('type', 'page')) }}">Semua posisi</a>
            @foreach (['Full-time', 'Contract', 'Internship'] as $type)
                <a class="filter-chip {{ ($filters['type'] ?? '') === $type ? 'is-selected' : '' }}" href="{{ route('home', array_merge(request()->except('page'), ['type' => $type])) }}">{{ $type }}</a>
            @endforeach
        </div>

        @if ($listings->isEmpty())
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">✳</span>
                <h3>Belum ada posisi yang cocok.</h3>
                <p>Coba ubah kata kunci atau filter pencarianmu.</p>
                <a class="text-link" href="{{ route('home') }}">Hapus semua filter <span aria-hidden="true">↗</span></a>
            </div>
        @else
            <div class="job-grid">
                @foreach ($listings as $index => $listing)
                    <article class="job-card reveal" style="--delay: {{ $index * 70 }}ms">
                        <div class="job-card-top">
                            <img class="job-company-logo" src="{{ asset('images/pka-logo.jpeg') }}" alt="">
                            <div class="job-card-tags">
                                @if ($listing->is_featured)
                                    <span class="tag tag-featured">Pilihan</span>
                                @endif
                                @if ($listing->is_sample)
                                    <span class="tag tag-demo">Contoh</span>
                                @endif
                            </div>
                            <span class="card-arrow" aria-hidden="true">↗</span>
                        </div>
                        <p class="job-department">{{ $listing->department }} <span>·</span> {{ $listing->employment_type }}</p>
                        <h3><a href="{{ route('jobs.show', $listing) }}">{{ $listing->title }}</a></h3>
                        <p class="job-excerpt">{{ \Illuminate\Support\Str::limit($listing->description, 112) }}</p>
                        <div class="job-meta">
                            <span><span aria-hidden="true">⌖</span> {{ $listing->location }}</span>
                            <span>{{ $listing->workplace_mode }}</span>
                        </div>
                        <div class="job-card-footer">
                            <span>{{ $listing->salary_min ? 'Rp '.number_format($listing->salary_min, 0, ',', '.').' / bulan' : 'Gaji: UMK SEMARANG' }}</span>
                            <a href="{{ route('jobs.show', $listing) }}" aria-label="Lihat detail {{ $listing->title }}">Lihat detail <span aria-hidden="true">→</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $listings->links() }}</div>
        @endif
    </section>

@endsection
