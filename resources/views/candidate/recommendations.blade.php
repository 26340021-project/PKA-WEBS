@extends('layouts.app', ['title' => 'Rekomendasi Posisi — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="candidate-app-page">
        <header class="candidate-page-heading">
            <span class="section-kicker">DIPERSONALISASI UNTUKMU</span>
            <h1>Rekomendasi posisi<span class="heading-dot">.</span></h1>
            <p>Posisi aktif diurutkan otomatis berdasarkan kecocokan keahlian yang tersimpan di profilmu.</p>
            <a class="candidate-heading-link" href="{{ route('home') }}">Jelajahi semua lowongan <span aria-hidden="true">↗</span></a>
        </header>
        @if ($recommendations->isEmpty())
            <section class="candidate-empty-state">
                <span class="candidate-empty-icon" aria-hidden="true">✧</span>
                <h2>Rekomendasi akan muncul di sini</h2>
                <p>Setujui penggunaan data profil dan tambahkan keahlian yang relevan. Rekomendasi akan diperbarui otomatis saat halaman ini dibuka.</p>
                <a class="button button-primary" href="{{ route('profile.edit') }}">Lengkapi profil <span aria-hidden="true">↗</span></a>
            </section>
        @else
            <div class="candidate-recommendation-list-page">
                @foreach ($recommendations as $recommendation)
                    <article class="candidate-recommendation-page-card">
                        <div class="candidate-rec-main">
                            <span class="candidate-rec-icon" aria-hidden="true">✳</span>
                            <div>
                                <span class="section-kicker">{{ $recommendation->careerListing->department }} · {{ $recommendation->careerListing->location }}</span>
                                <h2><a href="{{ route('jobs.show', $recommendation->careerListing) }}">{{ $recommendation->careerListing->title }}</a></h2>
                                <p>{{ count($recommendation->matched_skills ?? []) }} dari {{ $recommendation->required_count }} keahlian cocok · Dicek {{ $recommendation->updated_at->translatedFormat('d M Y') }}</p>
                            </div>
                        </div>
                        <div class="candidate-rec-score">
                            <div><strong>{{ $recommendation->match_score }}%</strong><span>kecocokan</span></div>
                            <div class="candidate-rec-track" role="progressbar" aria-label="Kecocokan {{ $recommendation->careerListing->title }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $recommendation->match_score }}"><span style="width: {{ $recommendation->match_score }}%"></span></div>
                        </div>
                        <div class="candidate-rec-skills">
                            @foreach ($recommendation->matched_skills ?? [] as $skill)<span class="is-matched">✓ {{ $skill }}</span>@endforeach
                            @foreach ($recommendation->missing_skills ?? [] as $skill)<span>{{ $skill }}</span>@endforeach
                        </div>
                        <a class="button button-outline button-small candidate-rec-action" href="{{ route('jobs.show', $recommendation->careerListing) }}">Lihat posisi <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $recommendations->links() }}</div>
        @endif
    </div>
@endsection
