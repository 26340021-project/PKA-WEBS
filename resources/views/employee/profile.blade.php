@extends('layouts.app', ['title' => 'Profil Saya — Karyawan PKA'])

@section('content')
    <div class="employee-portal employee-profile-page">
        <div class="breadcrumb"><a href="{{ route('employee.dashboard') }}">Portal karyawan</a><span>/</span><span>Profil saya</span></div>
        <section class="employee-welcome">
            <div><span class="section-kicker">PROFIL KARYAWAN</span><h1>Detail profil<span class="heading-dot">.</span></h1><p>Kelola informasi pribadi Anda. Nama akun dan email dikelola melalui HRD.</p></div>
            <span class="employee-welcome-mark" aria-hidden="true">◎</span>
        </section>

        <section class="employee-contract-card candidate-panel employee-profile-identity">
            <span class="section-kicker">IDENTITAS AKUN</span>
            <div class="employee-facts">
                <div><span>Nama</span><strong>{{ auth()->user()->name }}</strong></div>
                <div><span>Email</span><strong>{{ auth()->user()->email }}</strong></div>
                <div><span>Jabatan</span><strong>{{ auth()->user()->employeeRecord?->job_title ?? 'Karyawan' }}</strong></div>
            </div>
        </section>

        <form class="employee-profile-form" method="POST" action="{{ route('employee.profile.update') }}">
            @csrf
            @method('PUT')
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
                <div class="hrd-section-heading"><div><span class="section-kicker">RIWAYAT PENDIDIKAN &amp; KERJA</span><h2>Profil profesional</h2></div></div>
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
            <div class="employee-form-actions"><button class="button button-primary" type="submit">Simpan profil</button></div>
        </form>
    </div>
@endsection
