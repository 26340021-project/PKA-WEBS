@extends('layouts.app', ['title' => 'Profil Saya — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="candidate-profile-view">
        <section class="candidate-profile-view-card" aria-labelledby="candidate-profile-view-name">
            <header class="candidate-profile-view-hero">
                @if ($storedFiles['photo'])
                    <img class="candidate-profile-view-photo" style="object-position: {{ (int) ($profile?->photo_position_x ?? 50) }}% {{ (int) ($profile?->photo_position_y ?? 50) }}%" src="{{ route('profile.photo') }}" alt="Foto profil {{ auth()->user()->name }}">
                @else
                    <span class="candidate-profile-view-photo candidate-profile-view-initial" aria-hidden="true">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                @endif
                <span class="candidate-profile-view-badge"><span aria-hidden="true">✓</span> Profil lengkap</span>
                <span class="section-kicker">PROFIL PELAMAR</span>
                <h1 id="candidate-profile-view-name">{{ auth()->user()->name }}</h1>
                <p>{{ $profile?->headline }}</p>
            </header>

            <details class="candidate-profile-edit-guard" @if ($errors->has('edit_password')) open @endif>
                <summary class="button button-primary">Edit profil <span aria-hidden="true">✎</span></summary>
                <form method="POST" action="{{ route('profile.edit.verify') }}">
                    @csrf
                    <p>Masukkan kata sandi untuk membuka dan mengubah informasi profil.</p>
                    <label class="form-label" for="candidate-edit-password">Kata sandi akun</label>
                    <div class="password-field">
                        <input class="form-control" id="candidate-edit-password" name="edit_password" type="password" autocomplete="current-password" required>
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-edit-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                            <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7s-3.5 7-10 7a10.7 10.7 0 0 1-3-.4"/></svg>
                            <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
                        </button>
                    </div>
                    @error('edit_password')<span class="field-error">{{ $message }}</span>@enderror
                    <button class="button button-primary candidate-profile-verify-button" type="submit">Verifikasi &amp; lanjut edit</button>
                </form>
            </details>

            <div class="candidate-profile-view-details">
                <section class="candidate-profile-view-section">
                    <div class="candidate-profile-view-section-heading"><span aria-hidden="true">◎</span><h2>Kontak &amp; domisili</h2></div>
                    <dl>
                        <div><dt>Email</dt><dd>{{ auth()->user()->email }}</dd></div>
                        <div><dt>Nomor telepon</dt><dd>{{ $profile?->phone ?: 'Belum diisi' }}</dd></div>
                        <div><dt>Domisili</dt><dd>{{ $profile?->location ?: 'Belum diisi' }}</dd></div>
                        @if ($profile?->birth_place)<div><dt>Tempat lahir</dt><dd>{{ $profile->birth_place }}</dd></div>@endif
                        @if ($profile?->birth_date)<div><dt>Tanggal lahir</dt><dd>{{ \Illuminate\Support\Carbon::parse($profile->birth_date)->translatedFormat('d F Y') }}</dd></div>@endif
                        @if ($profile?->address)<div><dt>Alamat</dt><dd>{{ $profile->address }}</dd></div>@endif
                    </dl>
                </section>

                <section class="candidate-profile-view-section">
                    <div class="candidate-profile-view-section-heading"><span aria-hidden="true">▤</span><h2>Pendidikan</h2></div>
                    <dl>
                        <div><dt>Pendidikan terakhir</dt><dd>{{ $profile?->last_education ?: 'Belum diisi' }}</dd></div>
                        @if ($profile?->major)<div><dt>Jurusan</dt><dd>{{ $profile->major }}</dd></div>@endif
                        @if ($profile?->graduation_year)<div><dt>Tahun lulus</dt><dd>{{ $profile->graduation_year }}</dd></div>@endif
                    </dl>
                </section>

                @if ($profile?->summary)
                    <section class="candidate-profile-view-section">
                        <div class="candidate-profile-view-section-heading"><span aria-hidden="true">✧</span><h2>Tentang saya</h2></div>
                        <p class="candidate-profile-view-summary">{{ $profile->summary }}</p>
                    </section>
                @endif

                @if ($profile?->experience || $profile?->work_history)
                    <section class="candidate-profile-view-section">
                        <div class="candidate-profile-view-section-heading"><span aria-hidden="true">⌁</span><h2>Pengalaman</h2></div>
                        @if ($profile?->work_history)
                            <div class="candidate-profile-view-work">
                                @foreach ($profile->work_history as $work)
                                    <article><strong>{{ $work['company'] ?? 'Perusahaan' }}</strong><span>{{ $work['department'] ?? 'Bagian' }}@if (! empty($work['period'])) · {{ $work['period'] }}@endif</span></article>
                                @endforeach
                            </div>
                        @endif
                        @if ($profile?->experience)<p class="candidate-profile-view-summary">{{ $profile->experience }}</p>@endif
                    </section>
                @endif

                @if ($profile?->skills)
                    <section class="candidate-profile-view-section">
                        <div class="candidate-profile-view-section-heading"><span aria-hidden="true">◇</span><h2>Keahlian</h2></div>
                        <div class="candidate-profile-view-skills">
                            @foreach ($profile->skills as $skill)<span>{{ $skill }}</span>@endforeach
                        </div>
                    </section>
                @endif

                <section class="candidate-profile-view-section">
                    <div class="candidate-profile-view-section-heading"><span aria-hidden="true">▣</span><h2>Dokumen</h2></div>
                    <div class="candidate-profile-view-documents">
                        <span><b>CV</b>{{ $storedFiles['cv'] ? 'Tersimpan privat' : 'Belum diunggah' }}</span>
                        <span><b>Berkas pendukung</b>{{ collect(['ktp_document', 'diploma_document', 'certificate_document', 'other_document'])->filter(fn ($file) => $storedFiles[$file])->count() }} berkas tersimpan privat</span>
                    </div>
                </section>
            </div>
        </section>

        @include('candidate.partials.account-security')
    </div>
@endsection
