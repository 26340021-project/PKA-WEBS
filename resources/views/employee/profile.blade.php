@extends('layouts.app', ['title' => 'Profil Saya — Karyawan PKA'])

@section('content')
    <div class="employee-portal employee-profile-page">
        <div class="breadcrumb"><a href="{{ route('employee.profile') }}">Portal karyawan</a><span>/</span><span>Profil saya</span></div>
        <section class="employee-welcome">
            <div><span class="section-kicker">PROFIL KARYAWAN</span><h1>Profil saya<span class="heading-dot">.</span></h1><p>Detail data pribadi dan informasi pekerjaan Anda.</p></div>
            <span class="employee-welcome-mark" aria-hidden="true">◎</span>
        </section>

        @if ($errors->any())
            <div class="form-alert" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif

        @if ($isEditing)
            <form class="employee-profile-form" method="POST" action="{{ route('employee.profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <section class="employee-contract-card candidate-panel employee-profile-identity">
                    <div class="employee-profile-portrait">
                        @if ($hasPhoto)
                            <img src="{{ route('employee.profile.photo') }}" alt="Foto profil {{ auth()->user()->name }}">
                        @else
                            <span aria-hidden="true">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                        @endif
                    </div>
                    <span class="section-kicker">IDENTITAS AKUN</span>
                    <h2>{{ auth()->user()->name }}</h2>
                    <p>{{ auth()->user()->email }}</p>
                    <label class="form-field employee-profile-photo-field">
                        <span class="form-label">Foto profil (JPG, PNG, WebP · maks. 3 MB)</span>
                        <input class="form-control file-input" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                        @error('photo')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    @if ($hasPhoto)
                        <label class="employee-profile-remove-photo"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> Hapus foto profil</label>
                    @endif
                </section>

                <section class="dashboard-section hrd-section">
                    <div class="hrd-section-heading"><div><span class="section-kicker">INFORMASI PRIBADI</span><h2>Kontak &amp; biodata</h2><p>Data identitas dan biodata disimpan dengan perlindungan privasi.</p></div></div>
                    <div class="employee-form-grid">
                        <label class="form-field"><span class="form-label">Nomor telepon</span><input class="form-control" name="phone" value="{{ old('phone', $profile?->phone) }}" maxlength="32" autocomplete="tel">@error('phone')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Domisili</span><input class="form-control" name="location" value="{{ old('location', $profile?->location) }}" maxlength="120" autocomplete="address-level2">@error('location')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Tempat lahir</span><input class="form-control" name="birth_place" value="{{ old('birth_place', $profile?->birth_place) }}" maxlength="120" autocomplete="off">@error('birth_place')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Tanggal lahir</span><input class="form-control" type="date" name="birth_date" value="{{ old('birth_date', $profile?->birth_date) }}">@error('birth_date')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">NIK</span><input class="form-control" name="nik" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" value="{{ old('nik', $profile?->nik) }}" autocomplete="off">@error('nik')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Jenis kelamin</span><select class="form-control" name="gender"><option value="">Pilih (opsional)</option><option value="male" @selected(old('gender', $profile?->gender) === 'male')>Laki-laki</option><option value="female" @selected(old('gender', $profile?->gender) === 'female')>Perempuan</option><option value="undisclosed" @selected(old('gender', $profile?->gender) === 'undisclosed')>Tidak ingin menyebutkan</option></select>@error('gender')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field employee-form-wide"><span class="form-label">Alamat</span><textarea class="form-control" name="address" rows="3" maxlength="1000" autocomplete="street-address">{{ old('address', $profile?->address) }}</textarea>@error('address')<span class="field-error">{{ $message }}</span>@enderror</label>
                    </div>
                </section>

                <section class="dashboard-section hrd-section">
                    <div class="hrd-section-heading"><div><span class="section-kicker">PENDIDIKAN &amp; PROFIL PROFESIONAL</span><h2>Detail profil</h2></div></div>
                    <div class="employee-form-grid">
                        <label class="form-field employee-form-wide"><span class="form-label">Headline</span><input class="form-control" name="headline" value="{{ old('headline', $profile?->headline) }}" maxlength="160" placeholder="Contoh: Staf operasional">@error('headline')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Pendidikan terakhir</span><input class="form-control" name="last_education" value="{{ old('last_education', $profile?->last_education) }}" maxlength="120">@error('last_education')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Jurusan</span><input class="form-control" name="major" value="{{ old('major', $profile?->major) }}" maxlength="160">@error('major')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field"><span class="form-label">Tahun lulus</span><input class="form-control" type="number" name="graduation_year" value="{{ old('graduation_year', $profile?->graduation_year) }}" min="1950" max="{{ now()->year }}">@error('graduation_year')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field employee-form-wide"><span class="form-label">Ringkasan diri</span><textarea class="form-control" name="summary" rows="4" maxlength="3000">{{ old('summary', $profile?->summary) }}</textarea>@error('summary')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field employee-form-wide"><span class="form-label">Pengalaman kerja</span><textarea class="form-control" name="experience" rows="4" maxlength="5000">{{ old('experience', $profile?->experience) }}</textarea>@error('experience')<span class="field-error">{{ $message }}</span>@enderror</label>
                        <label class="form-field employee-form-wide"><span class="form-label">Pendidikan lainnya</span><textarea class="form-control" name="education" rows="3" maxlength="3000">{{ old('education', $profile?->education) }}</textarea>@error('education')<span class="field-error">{{ $message }}</span>@enderror</label>
                    </div>
                </section>

                <p class="employee-profile-clear-note">Mengosongkan kolom akan menghapus nilai pribadi pada kolom tersebut. Akun, data pekerjaan, dan riwayat karier tetap tersimpan.</p>
                <div class="employee-profile-form-actions">
                    <a class="button button-outline" href="{{ route('employee.profile') }}">Batal</a>
                    <button class="button button-primary" type="submit">Simpan profil</button>
                </div>
            </form>
        @else
            <article class="employee-profile-view-card">
                <header class="employee-profile-view-hero">
                    <div class="employee-profile-portrait">
                        @if ($hasPhoto)
                            <img src="{{ route('employee.profile.photo') }}" alt="Foto profil {{ auth()->user()->name }}">
                        @else
                            <span aria-hidden="true">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                        @endif
                    </div>
                    <span class="section-kicker">PROFIL KARYAWAN</span>
                    <h2>{{ auth()->user()->name }}</h2>
                    <p>{{ $profile?->headline ?: auth()->user()->employeeRecord?->job_title }}</p>
                    <span class="employee-profile-email">{{ auth()->user()->email }}</span>
                </header>

                <details class="candidate-profile-edit-guard" @if ($errors->has('edit_password')) open @endif>
                    <summary class="button button-primary">Edit profil <span aria-hidden="true">✎</span></summary>
                    <form method="POST" action="{{ route('employee.profile.verify') }}">
                        @csrf
                        <p>Masukkan kata sandi untuk membuka dan mengubah informasi profil.</p>
                        <label class="form-label" for="employee-edit-password">Kata sandi akun</label>
                        <div class="password-field">
                            <input class="form-control" id="employee-edit-password" name="edit_password" type="password" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="employee-edit-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                                <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7s-3.5 7-10 7a10.7 10.7 0 0 1-3-.4"/></svg>
                                <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
                            </button>
                        </div>
                        @error('edit_password')<span class="field-error">{{ $message }}</span>@enderror
                        <button class="button button-primary candidate-profile-verify-button" type="submit">Verifikasi &amp; lanjut edit</button>
                    </form>
                </details>

                <div class="employee-profile-view-details">
                    <section class="candidate-profile-view-section">
                        <div class="candidate-profile-view-section-heading"><span aria-hidden="true">◎</span><h2>Kontak &amp; domisili</h2></div>
                        <dl>
                            <div><dt>Email</dt><dd>{{ auth()->user()->email }}</dd></div>
                            <div><dt>Nomor telepon</dt><dd>{{ $profile?->phone ?: 'Belum diisi' }}</dd></div>
                            <div><dt>Domisili</dt><dd>{{ $profile?->location ?: 'Belum diisi' }}</dd></div>
                            <div><dt>Alamat</dt><dd>{{ $profile?->address ?: 'Belum diisi' }}</dd></div>
                            <div><dt>Tempat, tanggal lahir</dt><dd>{{ $profile?->birth_place ?: 'Belum diisi' }}@if ($profile?->birth_date) · {{ \Illuminate\Support\Carbon::parse($profile->birth_date)->translatedFormat('d F Y') }}@endif</dd></div>
                            <div><dt>NIK</dt><dd>{{ $profile?->nik ?: 'Belum diisi' }}</dd></div>
                            <div><dt>Jenis kelamin</dt><dd>{{ ['male' => 'Laki-laki', 'female' => 'Perempuan', 'undisclosed' => 'Tidak disebutkan'][$profile?->gender] ?? 'Belum diisi' }}</dd></div>
                        </dl>
                    </section>

                    <section class="candidate-profile-view-section">
                        <div class="candidate-profile-view-section-heading"><span aria-hidden="true">▤</span><h2>Pendidikan</h2></div>
                        <dl>
                            <div><dt>Pendidikan terakhir</dt><dd>{{ $profile?->last_education ?: 'Belum diisi' }}</dd></div>
                            <div><dt>Jurusan</dt><dd>{{ $profile?->major ?: 'Belum diisi' }}</dd></div>
                            <div><dt>Tahun lulus</dt><dd>{{ $profile?->graduation_year ?: 'Belum diisi' }}</dd></div>
                        </dl>
                    </section>

                    <section class="candidate-profile-view-section">
                        <div class="candidate-profile-view-section-heading"><span aria-hidden="true">⌁</span><h2>Informasi pekerjaan</h2></div>
                        <dl>
                            <div><dt>Jabatan</dt><dd>{{ auth()->user()->employeeRecord?->job_title ?: 'Belum diinformasikan' }}</dd></div>
                            <div><dt>Tanggal mulai</dt><dd>{{ auth()->user()->employeeRecord?->started_on?->translatedFormat('d F Y') ?: 'Belum diinformasikan' }}</dd></div>
                        </dl>
                    </section>

                    @if ($profile?->summary || $profile?->experience || $profile?->education)
                        <section class="candidate-profile-view-section">
                            <div class="candidate-profile-view-section-heading"><span aria-hidden="true">✧</span><h2>Profil profesional</h2></div>
                            @if ($profile?->summary)<p class="candidate-profile-view-summary">{{ $profile->summary }}</p>@endif
                            @if ($profile?->experience)<h3>Pengalaman</h3><p class="candidate-profile-view-summary">{{ $profile->experience }}</p>@endif
                            @if ($profile?->education)<h3>Pendidikan lainnya</h3><p class="candidate-profile-view-summary">{{ $profile->education }}</p>@endif
                        </section>
                    @endif
                </div>
            </article>
        @endif

        @include('candidate.partials.account-security')
    </div>
@endsection
