@extends('layouts.hrd', ['title' => 'Dashboard HRD — Karier PT Putra Kusuma Agung'])

@section('hrd-page-title', 'Ringkasan')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div>
                <span class="hrd-intro-kicker">RINGKASAN REKRUTMEN</span>
                <h1>Selamat datang, {{ str(auth()->user()->name)->before(' ') }}</h1>
                <p>Pantau posisi, lamaran, dan proses seleksi kandidat dari satu tempat.</p>
            </div>
            <a class="hrd-primary-action" href="{{ route('hrd.listings.index') }}"><span aria-hidden="true">＋</span> Tambah lowongan</a>
        </section>

        <section class="hrd-kpi-grid" aria-label="Ringkasan angka rekrutmen">
            <article class="hrd-kpi-card hrd-kpi-violet">
                <div class="hrd-kpi-heading"><span>LOWONGAN TERBIT</span><span class="hrd-kpi-icon" aria-hidden="true">▤</span></div>
                <strong>{{ $activeListingCount }}</strong>
                <small>Dari {{ $listingCount }} posisi yang dikelola</small>
                <a href="{{ route('hrd.listings.index') }}">Lihat lowongan <span aria-hidden="true">↗</span></a>
            </article>
            <article class="hrd-kpi-card hrd-kpi-cyan">
                <div class="hrd-kpi-heading"><span>TOTAL LAMARAN</span><span class="hrd-kpi-icon" aria-hidden="true">↗</span></div>
                <strong>{{ $applicationCount }}</strong>
                <small>Lamaran kandidat terdaftar</small>
                <a href="{{ route('hrd.applications.index') }}">Buka pipeline <span aria-hidden="true">↗</span></a>
            </article>
            <article class="hrd-kpi-card hrd-kpi-coral">
                <div class="hrd-kpi-heading"><span>PERLU DITINJAU</span><span class="hrd-kpi-icon" aria-hidden="true">◷</span></div>
                <strong>{{ $pendingCount }}</strong>
                <small>Menunggu tindak lanjut HRD</small>
                <a href="{{ route('hrd.applications.index') }}">Tinjau kandidat <span aria-hidden="true">↗</span></a>
            </article>
            <article class="hrd-kpi-card hrd-kpi-navy">
                <div class="hrd-kpi-heading"><span>KANDIDAT DITERIMA</span><span class="hrd-kpi-icon" aria-hidden="true">✓</span></div>
                <strong>{{ $acceptedCount }}</strong>
                <small>Lamaran berstatus diterima</small>
                <a href="{{ route('hrd.applications.index') }}">Lihat kandidat <span aria-hidden="true">↗</span></a>
            </article>
        </section>

        <section class="hrd-analytics-grid" aria-label="Analitik rekrutmen">
            <article class="hrd-panel hrd-trend-panel">
                <header class="hrd-panel-heading">
                    <div><span class="hrd-panel-eyebrow">OVERVIEW</span><h2>Aktivitas lamaran</h2></div>
                    <span class="hrd-period-chip">6 bulan terakhir</span>
                </header>
                <div class="hrd-chart-summary"><strong>{{ $applicationCount }}</strong><span>Total lamaran</span></div>
                <svg class="hrd-trend-chart" viewBox="0 0 620 205" role="img" aria-label="Grafik jumlah lamaran per bulan">
                    <defs>
                        <linearGradient id="hrd-trend-fill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" stop-color="#5e72e4" stop-opacity=".2"/>
                            <stop offset="100%" stop-color="#5e72e4" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <line class="hrd-chart-gridline" x1="30" y1="34" x2="590" y2="34"/>
                    <line class="hrd-chart-gridline" x1="30" y1="94" x2="590" y2="94"/>
                    <line class="hrd-chart-gridline" x1="30" y1="154" x2="590" y2="154"/>
                    <polygon points="30,154 {{ $trendPoints }} 590,154" fill="url(#hrd-trend-fill)"/>
                    <polyline class="hrd-trend-line" points="{{ $trendPoints }}"/>
                    @foreach ($monthlyApplications as $index => $month)
                        <circle class="hrd-trend-point" cx="{{ 30 + ($index * 112) }}" cy="{{ 154 - (int) round($month['count'] / max(1, $monthlyApplications->max('count')) * 120) }}" r="4"/>
                        <text class="hrd-chart-label" x="{{ 30 + ($index * 112) }}" y="184" text-anchor="middle">{{ $month['label'] }}</text>
                    @endforeach
                </svg>
            </article>

            @php
                $applicationStatuses = [
                    'submitted' => 'Baru',
                    'under_review' => 'Ditinjau',
                    'in_process' => 'Proses',
                    'shortlisted' => 'Lanjut',
                    'accepted' => 'Diterima',
                    'rejected' => 'Ditolak',
                ];
                $maxStatusCount = max(1, (int) $statusCounts->max());
            @endphp
            <article class="hrd-panel hrd-status-panel">
                <header class="hrd-panel-heading">
                    <div><span class="hrd-panel-eyebrow">PIPELINE</span><h2>Status kandidat</h2></div>
                    <a class="hrd-panel-link" href="{{ route('hrd.applications.index') }}">Detail <span aria-hidden="true">↗</span></a>
                </header>
                <div class="hrd-status-chart" role="img" aria-label="Jumlah kandidat berdasarkan status">
                    @foreach ($applicationStatuses as $status => $label)
                        @php
                            $count = (int) $statusCounts->get($status, 0);
                            $barHeight = $count > 0 ? max(8, (int) round($count / $maxStatusCount * 100)) : 3;
                        @endphp
                        <div class="hrd-status-column">
                            <strong>{{ $count }}</strong>
                            <div class="hrd-status-bar-track"><span class="hrd-status-bar hrd-status-bar-{{ $status }}" style="height: {{ $barHeight }}%"></span></div>
                            <small>{{ $label }}</small>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="hrd-panel hrd-listings-panel">
                <header class="hrd-panel-heading">
                    <div><span class="hrd-panel-eyebrow">{{ $listingCount }} POSISI</span><h2>Lowongan terbaru</h2></div>
                    <a class="hrd-panel-link" href="{{ route('hrd.listings.index') }}">Semua <span aria-hidden="true">↗</span></a>
                </header>
                <div class="hrd-quick-list">
                    @forelse ($listings as $listing)
                        <a class="hrd-quick-listing" href="{{ route('hrd.listings.index') }}">
                            <span class="hrd-listing-monogram">{{ str($listing->department)->substr(0, 1)->upper() }}</span>
                            <span class="hrd-listing-copy"><strong>{{ $listing->title }}</strong><small>{{ $listing->department }} · {{ $listing->applications_count }} pelamar</small></span>
                            <span class="hrd-listing-status hrd-listing-status-{{ $listing->status }}">{{ ['published' => 'Terbit', 'draft' => 'Draft', 'closed' => 'Ditutup'][$listing->status] ?? $listing->status }}</span>
                        </a>
                    @empty
                        <p class="hrd-listings-empty">Belum ada lowongan. Buat posisi pertama untuk mulai merekrut.</p>
                    @endforelse
                </div>
            </article>
        </section>
    </div>
@endsection
