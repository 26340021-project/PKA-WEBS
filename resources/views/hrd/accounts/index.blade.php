@extends('layouts.hrd', ['title' => 'Akun Kandidat — Dashboard HRD'])

@section('hrd-page-title', 'Akun kandidat')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div>
                <span class="hrd-intro-kicker">DATABASE KANDIDAT</span>
                <h1>Akun kandidat</h1>
                <p>Kelola akses dan lihat ringkasan profil kandidat tanpa menghapus riwayat lamaran.</p>
            </div>
            <span class="hrd-page-count">{{ $candidateCount }} akun</span>
        </section>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="hrd-account-stat-grid" aria-label="Ringkasan akun kandidat">
            <article><span>Total kandidat</span><strong>{{ $candidateCount }}</strong></article>
            <article><span>Akun aktif</span><strong>{{ $activeCount }}</strong></article>
            <article><span>Akun nonaktif</span><strong>{{ $inactiveCount }}</strong></article>
        </section>

        <details class="hrd-card hrd-create-account">
            <summary><span><strong>＋ Buat akun kandidat</strong><small>Akun baru akan memiliki peran kandidat, bukan admin HRD.</small></span><span class="hrd-account-chevron" aria-hidden="true">⌄</span></summary>
            <form class="hrd-account-form" method="POST" action="{{ route('hrd.accounts.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="hrd-account-form-grid">
                    <label class="form-field"><span class="form-label">Nama lengkap</span><input class="form-control" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">@error('name')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field"><span class="form-label">Email</span><input class="form-control" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field"><span class="form-label">Nomor telepon</span><input class="form-control" name="phone" type="tel" value="{{ old('phone') }}" maxlength="32" autocomplete="tel">@error('phone')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field"><span class="form-label">Domisili</span><input class="form-control" name="location" value="{{ old('location') }}" maxlength="120" autocomplete="address-level2">@error('location')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <div class="form-field"><label class="form-label" for="candidate-password">Kata sandi sementara</label><div class="password-field"><input class="form-control" id="candidate-password" name="password" type="password" required minlength="12" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false"><svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg><span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span></button></div>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="candidate-password-confirmation">Ulangi kata sandi</label><div class="password-field"><input class="form-control" id="candidate-password-confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-password-confirmation" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false"><svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg><span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span></button></div></div>
                    <label class="form-field hrd-account-wide"><span class="form-label">Foto profil (opsional)</span><input class="form-control file-input" name="photo" type="file" accept="image/jpeg,image/png,image/webp"><span class="form-hint">JPG, PNG, atau WebP. Maksimal 3 MB; disimpan privat.</span>@error('photo')<span class="field-error">{{ $message }}</span>@enderror</label>
                </div>
                <p class="hrd-account-security-note">Kata sandi minimal 12 karakter dengan huruf besar/kecil, angka, dan simbol.</p>
                <button class="button button-primary button-small" type="submit">Buat akun</button>
            </form>
        </details>

        <section class="dashboard-section hrd-section hrd-accounts-section">
            <div class="hrd-section-heading">
                <div><span class="section-kicker">DATA TERDAFTAR</span><h2>Daftar kandidat<span class="heading-dot">.</span></h2><p>Foto, kontak, status akun, dan jumlah lamaran.</p></div>
                <span class="hrd-section-mark" aria-hidden="true">♙</span>
            </div>

            <form class="hrd-account-search" method="GET" action="{{ route('hrd.accounts.index') }}">
                <label class="visually-hidden" for="candidate-search">Cari nama, email, atau nomor telepon</label>
                <input class="form-control" id="candidate-search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama, email, atau nomor telepon...">
                <button class="button button-dark button-small" type="submit">Cari</button>
                @if ($search !== '')
                    <a class="button button-outline button-small" href="{{ route('hrd.accounts.index') }}">Hapus filter</a>
                @endif
            </form>

            <div class="hrd-account-list">
                @forelse ($candidates as $candidate)
                    <article class="hrd-account-row">
                        @if ($candidate->candidateProfile?->photo_path)
                            <img class="hrd-candidate-photo" src="{{ route('hrd.accounts.photo', $candidate) }}" alt="Foto {{ $candidate->name }}">
                        @else
                            <span class="hrd-candidate-photo hrd-candidate-initial" aria-hidden="true">{{ str($candidate->name)->substr(0, 1)->upper() }}</span>
                        @endif
                        <div class="hrd-account-row-main">
                            <a href="{{ route('hrd.accounts.show', $candidate) }}"><strong>{{ $candidate->name }}</strong></a>
                            <span>{{ $candidate->email }}</span>
                            <small>{{ $candidate->candidateProfile?->headline ?: ($candidate->candidateProfile?->location ?: 'Profil belum dilengkapi') }}</small>
                        </div>
                        <div class="hrd-account-row-meta">
                            <span>{{ $candidate->applications_count }} lamaran</span>
                            <span @class(['hrd-account-status', 'is-inactive' => ! $candidate->is_active])>{{ $candidate->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <a class="button button-outline button-small" href="{{ route('hrd.accounts.show', $candidate) }}">Detail</a>
                    </article>
                @empty
                    <div class="empty-state"><h3>Kandidat tidak ditemukan.</h3><p>Coba kata kunci lain atau buat akun kandidat baru.</p></div>
                @endforelse
            </div>
            <div class="pagination-wrap">{{ $candidates->links() }}</div>
        </section>
    </div>
@endsection
