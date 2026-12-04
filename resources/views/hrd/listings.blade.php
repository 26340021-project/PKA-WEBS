@extends('layouts.hrd', ['title' => 'Kelola Lowongan — Dashboard HRD'])

@section('hrd-page-title', 'Lowongan')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div>
                <span class="hrd-intro-kicker">MANAJEMEN POSISI</span>
                <h1>Kelola lowongan kerja</h1>
                <p>Buat, perbarui, dan atur status publikasi kesempatan kerja.</p>
            </div>
            <span class="hrd-page-count">{{ $listings->count() }} posisi</span>
        </section>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="dashboard-section hrd-section" id="lowongan-baru">
            <div class="hrd-section-heading">
                <div><span class="section-kicker">BUAT POSISI</span><h2>Tambah lowongan baru<span class="heading-dot">.</span></h2><p>Lengkapi deskripsi dan persyaratan posisi.</p></div>
                <span class="hrd-section-mark" aria-hidden="true">＋</span>
            </div>
            @include('hrd._listing-form', ['listing' => null, 'action' => route('hrd.listings.store'), 'method' => 'POST'])
        </section>

        <section class="dashboard-section hrd-section">
            <div class="hrd-section-heading">
                <div><span class="section-kicker">DAFTAR POSISI</span><h2>Semua lowongan<span class="heading-dot">.</span></h2><p>Posisi aktif, draft, dan yang sudah ditutup.</p></div>
                <span class="hrd-section-mark" aria-hidden="true">▤</span>
            </div>
            @forelse ($listings as $listing)
                <details class="hrd-card">
                    <summary>
                        @if ($listing->image_path)
                            <img class="hrd-listing-thumb" src="{{ asset($listing->image_path) }}" alt="" loading="lazy">
                        @endif
                        <span><strong>{{ $listing->title }}</strong><small>{{ $listing->department }} · {{ $listing->location }} · {{ $listing->applications_count }} lamaran</small></span>
                        <span class="tag {{ $listing->status === 'published' ? 'tag-featured' : 'tag-demo' }}">{{ ['published' => 'Terbit', 'draft' => 'Draft', 'closed' => 'Ditutup'][$listing->status] ?? $listing->status }}</span>
                    </summary>
                    @include('hrd._listing-form', ['listing' => $listing, 'action' => route('hrd.listings.update', $listing), 'method' => 'PUT'])
                    <form method="POST" action="{{ route('hrd.listings.destroy', $listing) }}" onsubmit="return confirm('Hapus lowongan ini beserta semua lamaran terkait?')">
                        @csrf
                        @method('DELETE')
                        <button class="hrd-delete" type="submit">Hapus lowongan dan lamaran terkait</button>
                    </form>
                </details>
            @empty
                <div class="empty-state"><h3>Belum ada lowongan.</h3><p>Buat posisi pertama menggunakan formulir di atas.</p></div>
            @endforelse
        </section>
    </div>
@endsection
