@extends('layouts.hrd', ['title' => 'Profil Kandidat — Dashboard HRD'])

@section('hrd-page-title', 'Detail kandidat')

@section('content')
    @php($profile = $candidate->candidateProfile)
    @php($genderLabels = ['male' => 'Laki-laki', 'female' => 'Perempuan', 'undisclosed' => 'Tidak ingin menyebutkan'])
    <div class="hrd-dashboard">
        @if ($unreadableSensitiveFields)
            <div class="form-alert" role="alert">
                Sebagian biodata terenkripsi tidak dapat dibuka dengan konfigurasi saat ini. Tidak ada data yang diubah. Periksa APP_KEY dan APP_PREVIOUS_KEYS Railway untuk memulihkan akses.
            </div>
        @endif
        <section class="hrd-dashboard-intro">
            <div>
                <span class="hrd-intro-kicker">PROFIL DAN RIWAYAT LAMARAN</span>
                <h1>Detail kandidat</h1>
                <p>Data pribadi hanya dapat dilihat oleh tim HRD yang berwenang.</p>
            </div>
            <a class="button button-outline button-small" href="{{ route('hrd.accounts.index') }}">← Kembali ke akun</a>
        </section>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="hrd-candidate-profile-card">
            @if ($profile?->photo_path)
                <img class="hrd-profile-photo" src="{{ route('hrd.accounts.photo', $candidate) }}" alt="Foto {{ $candidate->name }}">
            @else
                <span class="hrd-profile-photo hrd-candidate-initial" aria-hidden="true">{{ str($candidate->name)->substr(0, 1)->upper() }}</span>
            @endif
            <div class="hrd-profile-main">
                <span class="hrd-intro-kicker">KANDIDAT · {{ $candidate->applications->count() }} LAMARAN</span>
                <h2>{{ $candidate->name }}</h2>
                <p>{{ $profile?->headline ?: 'Headline profesional belum diisi' }}</p>
                <div class="hrd-profile-contact"><span>{{ $candidate->email }}</span>@if ($profile?->phone)<span>{{ $profile->phone }}</span>@endif @if ($profile?->location)<span>{{ $profile->location }}</span>@endif</div>
            </div>
            <div class="hrd-profile-actions">
                <span @class(['hrd-account-status', 'is-inactive' => ! $candidate->is_active])>{{ $candidate->is_active ? 'Akun aktif' : 'Akun nonaktif' }}</span>
                <form method="POST" action="{{ route('hrd.accounts.status', $candidate) }}" onsubmit="return confirm('{{ $candidate->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun kandidat ini?')">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="is_active" value="{{ $candidate->is_active ? '0' : '1' }}">
                    <button class="button {{ $candidate->is_active ? 'button-outline' : 'button-primary' }} button-small" type="submit">{{ $candidate->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</button>
                </form>
            </div>
        </section>

        <section class="dashboard-section hrd-section hrd-candidate-biodata">
            <div class="hrd-section-heading">
                <div><span class="section-kicker">BIODATA KARYAWAN</span><h2>Data diri &amp; kontak darurat<span class="heading-dot">.</span></h2><p>Data identitas dan keluarga hanya tersedia untuk HRD berwenang.</p></div>
                <span class="hrd-section-mark" aria-hidden="true">♙</span>
            </div>
            <dl class="hrd-profile-details">
                <div><dt>Nama karyawan</dt><dd>{{ $candidate->name }}</dd></div>
                <div><dt>Tempat, tanggal lahir</dt><dd>{{ in_array('birth_place', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($profile?->birth_place ?: 'Belum diisi.') }}@if (in_array('birth_date', $unreadableSensitiveFields, true)), tidak dapat dibuka.@elseif ($profile?->birth_date), {{ $profile->birth_date }}@endif</dd></div>
                <div><dt>No. NIK / KTP</dt><dd>{{ in_array('nik', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($profile?->nik ?: 'Belum diisi.') }}</dd></div>
                <div><dt>Alamat lengkap</dt><dd>{{ in_array('address', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($profile?->address ?: 'Belum diisi.') }}</dd></div>
                <div><dt>No. telepon</dt><dd>{{ $profile?->phone ?: 'Belum diisi.' }}</dd></div>
                <div><dt>Jenis kelamin</dt><dd>{{ in_array('gender', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($genderLabels[$profile?->gender] ?? 'Belum diisi.') }}</dd></div>
                <div><dt>Email</dt><dd>{{ $candidate->email }}</dd></div>
                <div><dt>Pendidikan formal</dt><dd>{{ implode(' · ', array_filter([$profile?->last_education, $profile?->major, $profile?->graduation_year])) ?: 'Belum diisi.' }}</dd></div>
                <div>
                    <dt>Riwayat kerja</dt>
                    <dd>
                        @if ($profile?->work_history)
                            @foreach ($profile->work_history as $work)
                                <span class="hrd-biodata-work">{{ implode(' · ', array_filter([$work['company'] ?? null, $work['department'] ?? null, $work['period'] ?? null])) }}</span>
                            @endforeach
                        @else
                            Belum diisi.
                        @endif
                    </dd>
                </div>
                <div><dt>Nama ibu kandung</dt><dd>{{ in_array('mother_name', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($profile?->mother_name ?: 'Belum diisi.') }}</dd></div>
                <div><dt>Kontak keluarga darurat</dt><dd>{{ in_array('emergency_contact_name', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($profile?->emergency_contact_name ?: 'Belum diisi.') }}@if (in_array('emergency_contact_phone', $unreadableSensitiveFields, true))<br>Tidak dapat dibuka.@elseif ($profile?->emergency_contact_phone)<br>{{ $profile->emergency_contact_phone }}@endif</dd></div>
                <div><dt>Alamat kontak darurat</dt><dd>{{ in_array('emergency_contact_address', $unreadableSensitiveFields, true) ? 'Tidak dapat dibuka.' : ($profile?->emergency_contact_address ?: 'Belum diisi.') }}</dd></div>
            </dl>
        </section>

        <div class="hrd-candidate-detail-grid">
            <section class="dashboard-section hrd-section">
                <div class="hrd-section-heading">
                    <div><span class="section-kicker">PROFIL KANDIDAT</span><h2>Informasi profesional<span class="heading-dot">.</span></h2></div>
                    <span class="hrd-section-mark" aria-hidden="true">♙</span>
                </div>
                <dl class="hrd-profile-details">
                    <div><dt>Ringkasan diri</dt><dd>{{ $profile?->summary ?: 'Belum diisi.' }}</dd></div>
                    <div><dt>Keahlian</dt><dd>@if ($profile?->skills)@foreach ($profile->skills as $skill)<span class="hrd-skill-chip">{{ $skill }}</span>@endforeach @else Belum diisi.@endif</dd></div>
                    <div><dt>Pengalaman kerja</dt><dd>{{ $profile?->experience ?: 'Belum diisi.' }}</dd></div>
                    <div><dt>Pendidikan</dt><dd>{{ $profile?->education ?: 'Belum diisi.' }}</dd></div>
                    <div>
                        <dt>CV profil terbaru</dt>
                        <dd>
                            @if ($profile?->cv_file_path)
                                <a class="hrd-document-link" href="{{ route('hrd.accounts.cv', $candidate) }}">Unduh CV terbaru (PDF) ↗</a>
                            @else
                                Belum ada CV profil.
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Berkas pendukung</dt>
                        <dd class="hrd-candidate-documents">
                            @php($documents = [
                                'ktp' => ['path' => $profile?->ktp_file_path, 'label' => 'KTP'],
                                'diploma' => ['path' => $profile?->diploma_file_path, 'label' => 'Ijazah'],
                                'certificate' => ['path' => $profile?->certificate_file_path, 'label' => 'Sertifikat'],
                                'other' => ['path' => $profile?->other_file_path, 'label' => 'Berkas lain'],
                            ])
                            @php($hasDocuments = false)
                            @foreach ($documents as $document => $details)
                                @if ($details['path'])
                                    @php($hasDocuments = true)
                                    <a class="hrd-document-link" href="{{ route('hrd.accounts.documents', ['candidate' => $candidate, 'document' => $document]) }}">Unduh {{ $details['label'] }} ↗</a>
                                @endif
                            @endforeach
                            @unless ($hasDocuments)
                                Belum ada berkas pendukung.
                            @endunless
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="dashboard-section hrd-section">
                <div class="hrd-section-heading">
                    <div><span class="section-kicker">RIWAYAT SELEKSI</span><h2>Lamaran kandidat<span class="heading-dot">.</span></h2></div>
                    <span class="hrd-section-mark" aria-hidden="true">↗</span>
                </div>
                @forelse ($candidate->applications as $application)
                    <article class="hrd-candidate-application">
                        <div class="hrd-candidate-application-heading">
                            <span><strong>{{ $application->careerListing->title }}</strong><small>{{ $application->careerListing->department }} · {{ $application->created_at->translatedFormat('d M Y') }}</small></span>
                            <span class="hrd-listing-status hrd-listing-status-{{ $application->status }}">{{ ['submitted' => 'Terkirim', 'under_review' => 'Ditinjau', 'in_process' => 'Proses', 'shortlisted' => 'Tahap lanjut', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'][$application->status] ?? $application->status }}</span>
                        </div>
                        @if ($application->careerListing->requirements)
                            <div class="hrd-requirements"><strong>Persyaratan posisi</strong><ul>@foreach ($application->careerListing->requirements as $requirement)<li>{{ $requirement }}</li>@endforeach</ul></div>
                        @endif
                        @if ($application->matched_skills)
                            <p class="hrd-match-summary">Keahlian yang cocok: {{ implode(', ', $application->matched_skills) }}</p>
                        @endif
                        <div class="hrd-application-links">
                            <a href="{{ route('hrd.applications.cv', $application) }}">CV saat melamar ↗</a>
                            <a href="{{ route('hrd.chat.index', $application) }}">Percakapan ↗</a>
                        </div>
                    </article>
                @empty
                    <div class="empty-state"><h3>Belum ada riwayat lamaran.</h3><p>Lamaran kandidat akan terlihat di sini.</p></div>
                @endforelse
            </section>
        </div>

        <section class="dashboard-section hrd-section" id="edit-account">
            <div class="hrd-section-heading">
                <div><span class="section-kicker">PEMELIHARAAN DATA</span><h2>Perbarui akun &amp; profil<span class="heading-dot">.</span></h2><p>Kosongkan kata sandi bila tidak ingin menggantinya.</p></div>
                <span class="hrd-section-mark" aria-hidden="true">✎</span>
            </div>
            <form class="hrd-account-form" method="POST" action="{{ route('hrd.accounts.update', $candidate) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="hrd-account-form-grid">
                    <label class="form-field"><span class="form-label">Nama lengkap</span><input class="form-control" name="name" value="{{ old('name', $candidate->name) }}" required maxlength="120">@error('name')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field"><span class="form-label">Email</span><input class="form-control" name="email" type="email" value="{{ old('email', $candidate->email) }}" required maxlength="255">@error('email')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field"><span class="form-label">Nomor telepon</span><input class="form-control" name="phone" type="tel" value="{{ old('phone', $profile?->phone) }}" maxlength="32">@error('phone')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field"><span class="form-label">Domisili</span><input class="form-control" name="location" value="{{ old('location', $profile?->location) }}" maxlength="120">@error('location')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field hrd-account-wide"><span class="form-label">Headline profesional</span><input class="form-control" name="headline" value="{{ old('headline', $profile?->headline) }}" maxlength="140">@error('headline')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field hrd-account-wide"><span class="form-label">Ringkasan diri</span><textarea class="form-control" name="summary" rows="3" maxlength="3000">{{ old('summary', $profile?->summary) }}</textarea>@error('summary')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field hrd-account-wide"><span class="form-label">Keahlian (pisahkan koma atau baris baru)</span><textarea class="form-control" name="skills" rows="3">{{ old('skills', implode("\n", $profile?->skills ?? [])) }}</textarea>@error('skills')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field hrd-account-wide"><span class="form-label">Pengalaman kerja</span><textarea class="form-control" name="experience" rows="4" maxlength="5000">{{ old('experience', $profile?->experience) }}</textarea>@error('experience')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field hrd-account-wide"><span class="form-label">Pendidikan</span><textarea class="form-control" name="education" rows="3" maxlength="3000">{{ old('education', $profile?->education) }}</textarea>@error('education')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <label class="form-field hrd-account-wide"><span class="form-label">Ganti foto profil (opsional)</span><input class="form-control file-input" name="photo" type="file" accept="image/jpeg,image/png,image/webp"><span class="form-hint">JPG, PNG, atau WebP. Maksimal 3 MB; foto disimpan privat.</span>@error('photo')<span class="field-error">{{ $message }}</span>@enderror</label>
                    <div class="form-field"><label class="form-label" for="candidate-edit-password">Kata sandi baru (opsional)</label><div class="password-field"><input class="form-control" id="candidate-edit-password" name="password" type="password" minlength="12" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-edit-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false"><svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg><span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span></button></div>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="candidate-edit-password-confirmation">Konfirmasi kata sandi baru</label><div class="password-field"><input class="form-control" id="candidate-edit-password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-edit-password-confirmation" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false"><svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg><span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span></button></div></div>
                </div>
                <p class="hrd-account-security-note">Kata sandi baru minimal 12 karakter dengan huruf besar/kecil, angka, dan simbol.</p>
                <button class="button button-primary button-small" type="submit">Simpan perubahan</button>
            </form>
        </section>
    </div>
@endsection
