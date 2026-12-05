@extends('layouts.app', ['title' => 'Profil & CV — Karier PT Putra Kusuma Agung'])

@section('content')
    <div class="candidate-profile-page">
        <div class="breadcrumb"><a href="{{ route('dashboard') }}">Dashboard</a><span>/</span><span>Profil kandidat</span></div>
        <section class="profile-page-heading candidate-profile-heading">
            <div class="candidate-profile-heading-copy"><span class="section-kicker">PROFIL KANDIDAT</span><h1>Ceritakan tentang dirimu<span class="heading-dot">.</span></h1><p>Informasi ini membantu tim rekrutmen mengenal pengalaman dan keahlianmu.</p></div>
            @if ($storedFiles['photo'])
                <img class="profile-avatar candidate-profile-avatar" data-photo-position-preview data-original-src="{{ route('profile.photo') }}" style="object-position: {{ $profile?->photo_position_x ?? 50 }}% {{ $profile?->photo_position_y ?? 50 }}%" src="{{ route('profile.photo') }}" alt="Foto profil {{ auth()->user()->name }}">
            @else
                <div class="profile-avatar candidate-profile-avatar" data-photo-position-fallback>{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</div>
                <img class="profile-avatar candidate-profile-avatar" data-photo-position-preview alt="Pratinjau foto profil" style="display:none;object-position: {{ $profile?->photo_position_x ?? 50 }}% {{ $profile?->photo_position_y ?? 50 }}%">
            @endif
        </section>
        @if ($unreadableSensitiveFields)
            <div class="form-alert" role="alert">
                Sebagian data profil belum bisa ditampilkan saat ini. Data tersebut tidak akan berubah saat formulir disimpan. Jika ingin memperbaruinya, silakan isi kembali kolom terkait.
            </div>
        @endif
        @if ($errors->has('cv'))
            <div class="form-alert" role="alert">{{ $errors->first('cv') }}</div>
        @endif
        <form class="profile-form candidate-profile-form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" data-async-upload>
            @csrf
            @method('PUT')
            @if ($requiresPrivacyConsent)
            <aside class="privacy-consent-notice" aria-labelledby="privacy-consent-title" data-privacy-consent-notice data-privacy-consent-url="{{ route('profile.privacy-consent') }}">
                <h2 id="privacy-consent-title">Informasi penggunaan data pribadi</h2>
                <p>Data profil dan berkas yang kamu kirim dipakai untuk proses rekrutmen PT Putra Kusuma Agung, termasuk penilaian lamaran oleh HRD yang berwenang. Data dapat mencakup identitas, kontak, pendidikan, pengalaman, foto, CV, dokumen, serta kontak darurat pihak ketiga yang kamu cantumkan.</p>
                <p>Data disimpan selama proses rekrutmen dan ditinjau untuk dihapus atau dianonimkan paling lambat 2 tahun setelah aktivitas rekrutmen terakhir, kecuali perlu disimpan untuk kewajiban hukum atau penyelesaian sengketa. Kamu dapat meminta akses, perbaikan, atau penghapusan dan menarik persetujuan melalui <a href="mailto:{{ config('careers.hrd_email') }}">{{ config('careers.hrd_email') }}</a>. Penarikan tidak membatalkan pemrosesan yang telah dilakukan secara sah.</p>
                <p>Dasar pemrosesan dapat berbeda menurut tujuan dan ketentuan hukum; persetujuan ini khusus untuk pengiriman serta penggunaan data profil dan dokumen di portal. <a href="{{ route('privacy.notice') }}">Baca pemberitahuan privasi lengkap</a> dan <a href="https://jdih.komdigi.go.id/produk_hukum/view/id/832/t/undangundang+nomor+27+tahun+2022" target="_blank" rel="noopener noreferrer">UU No. 27 Tahun 2022 (JDIH Komdigi)</a>.</p>
                <label class="privacy-consent-check">
                    <input type="checkbox" name="privacy_consent" value="1" data-privacy-consent-toggle @checked(old('privacy_consent')) required>
                    <span>Saya telah membaca pemberitahuan dan menyetujui pemrosesan data profil serta dokumen yang saya kirim untuk tujuan rekrutmen. Saya berwenang memberikan kontak darurat yang saya cantumkan.</span>
                </label>
                <input type="hidden" name="privacy_notice_version" value="{{ \App\Models\CandidateProfile::PRIVACY_NOTICE_VERSION }}">
                <p class="privacy-consent-feedback" data-privacy-consent-feedback aria-live="polite"></p>
                @error('privacy_consent')<span class="field-error">{{ $message }}</span>@enderror
            </aside>
            @endif
            <section class="profile-form-section candidate-profile-section">
                <div class="form-section-intro"><span class="section-kicker">01 / BIODATA</span><h2>Data diri karyawan</h2><p>Lengkapi identitas dan informasi kontak yang diperlukan tim rekrutmen.</p></div>
                <div class="form-fields">
                    <div class="form-field"><label class="form-label" for="name">Nama lengkap</label><input class="form-control is-readonly" id="name" value="{{ auth()->user()->name }}" readonly><span class="form-hint">Nama diambil dari akun dan belum dapat diubah.</span></div>
                    <div class="form-field"><label class="form-label" for="email">Email</label><input class="form-control is-readonly" id="email" value="{{ auth()->user()->email }}" readonly></div>
                    <div class="form-field"><label class="form-label" for="phone">Nomor telepon</label><input class="form-control" id="phone" name="phone" type="tel" value="{{ old('phone', $profile?->phone) }}" autocomplete="tel" placeholder="+62 8xx xxxx xxxx">@error('phone')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="location">Domisili</label><input class="form-control" id="location" name="location" value="{{ old('location', $profile?->location) }}" autocomplete="address-level2" placeholder="Kota tempat tinggal">@error('location')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="birth_place">Tempat lahir</label><input class="form-control" id="birth_place" name="birth_place" value="{{ old('birth_place', $profile?->birth_place) }}" maxlength="120">@error('birth_place')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="birth_date">Tanggal lahir</label><input class="form-control" id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', $profile?->birth_date) }}">@error('birth_date')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="nik">No. NIK / KTP</label><input class="form-control" id="nik" name="nik" inputmode="numeric" maxlength="16" value="{{ old('nik', $profile?->nik) }}" placeholder="16 digit NIK"><span class="form-hint">NIK dienkripsi saat disimpan.</span>@error('nik')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="gender">Jenis kelamin</label><select class="form-control" id="gender" name="gender"><option value="">Pilih jenis kelamin</option><option value="male" @selected(old('gender', $profile?->gender) === 'male')>Laki-laki</option><option value="female" @selected(old('gender', $profile?->gender) === 'female')>Perempuan</option><option value="undisclosed" @selected(old('gender', $profile?->gender) === 'undisclosed')>Tidak ingin menyebutkan</option></select>@error('gender')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide"><label class="form-label" for="address">Alamat lengkap</label><textarea class="form-control" id="address" name="address" rows="3" maxlength="1000" autocomplete="street-address">{{ old('address', $profile?->address) }}</textarea>@error('address')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide candidate-photo-field">
                        <label class="form-label" for="photo">Foto profil (opsional)</label>
                        <input class="form-control file-input" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-photo-position-file>
                        <span class="form-hint">JPG, PNG, atau WebP. Maksimal 3 MB; foto hanya terlihat di portal saat masuk.</span>
                        @if ($profile?->photo_path && ! $storedFiles['photo'])<span class="form-hint">Foto sebelumnya tidak tersedia. Silakan unggah ulang jika masih ingin menggunakannya.</span>@endif
                        @if ($storedFiles['photo'])<label class="privacy-consent-check"><input type="checkbox" name="remove_photo" value="1" data-candidate-remove><span>Hapus foto profil (diabaikan jika foto pengganti diunggah).</span></label>@endif
                        @error('photo')<span class="field-error">{{ $message }}</span>@enderror
                        <div class="candidate-photo-editor" data-photo-crop data-original-x="{{ old('photo_position_x', $profile?->photo_position_x ?? 50) }}" data-original-y="{{ old('photo_position_y', $profile?->photo_position_y ?? 50) }}">
                            <div class="candidate-photo-crop-stage" data-photo-crop-stage aria-label="Pratinjau area potong foto. Seret foto untuk mengatur posisinya.">
                                <img class="candidate-photo-crop-image" data-photo-crop-image data-original-src="{{ $storedFiles['photo'] ? route('profile.photo') : '' }}" @if ($storedFiles['photo']) src="{{ route('profile.photo') }}" @else hidden @endif alt="Pratinjau crop foto kandidat" draggable="false">
                                <span class="candidate-photo-crop-empty" data-photo-crop-empty @if ($storedFiles['photo']) hidden @endif><span aria-hidden="true">＋</span><strong>Pratinjau foto</strong><small>Pilih foto untuk mulai mengatur crop</small></span>
                                <span class="candidate-photo-crop-grid" aria-hidden="true"></span>
                                <span class="candidate-photo-crop-tag">AREA FOTO</span>
                            </div>
                            <div class="candidate-photo-editor-controls">
                                <div class="candidate-photo-zoom-heading"><label class="form-label" for="photo_zoom">Zoom foto</label><output data-photo-zoom-output>1.0×</output></div>
                                <div class="candidate-photo-zoom-control">
                                    <button class="candidate-photo-zoom-button" type="button" data-photo-zoom-out aria-label="Perkecil foto">−</button>
                                    <input id="photo_zoom" type="range" min="100" max="300" step="5" value="100" data-photo-zoom aria-label="Tingkat zoom foto">
                                    <button class="candidate-photo-zoom-button" type="button" data-photo-zoom-in aria-label="Perbesar foto">+</button>
                                </div>
                                <label class="photo-position-control">Horizontal <input type="range" name="photo_position_x" min="0" max="100" value="{{ old('photo_position_x', $profile?->photo_position_x ?? 50) }}" data-photo-position-x><output>{{ old('photo_position_x', $profile?->photo_position_x ?? 50) }}%</output></label>
                                <label class="photo-position-control">Vertikal <input type="range" name="photo_position_y" min="0" max="100" value="{{ old('photo_position_y', $profile?->photo_position_y ?? 50) }}" data-photo-position-y><output>{{ old('photo_position_y', $profile?->photo_position_y ?? 50) }}%</output></label>
                                <button class="candidate-photo-reset" type="button" data-photo-crop-reset>Atur ulang crop</button>
                                <p>Sentuh lalu geser foto untuk menentukan area potong berbentuk persegi. Zoom dan posisi akan diterapkan saat disimpan.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-field form-field-wide"><label class="form-label" for="headline">Headline profesional</label><input class="form-control" id="headline" name="headline" value="{{ old('headline', $profile?->headline) }}" maxlength="140" placeholder="Contoh: Staf administrasi dengan pengalaman 2 tahun">@error('headline')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide"><label class="form-label" for="summary">Ringkasan diri</label><textarea class="form-control" id="summary" name="summary" rows="4" maxlength="3000" placeholder="Ceritakan pengalaman, minat, dan hal yang ingin kamu capai.">{{ old('summary', $profile?->summary) }}</textarea>@error('summary')<span class="field-error">{{ $message }}</span>@enderror</div>
                </div>
            </section>
            <section class="profile-form-section candidate-profile-section">
                <div class="form-section-intro"><span class="section-kicker">02 / PENDIDIKAN</span><h2>Pendidikan formal</h2><p>Isi pendidikan terakhir dan informasi kelulusanmu.</p></div>
                <div class="form-fields">
                    <div class="form-field"><label class="form-label" for="last_education">Pendidikan terakhir</label><input class="form-control" id="last_education" name="last_education" value="{{ old('last_education', $profile?->last_education) }}" maxlength="120" placeholder="Contoh: SMA / S1">@error('last_education')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="major">Jurusan</label><input class="form-control" id="major" name="major" value="{{ old('major', $profile?->major) }}" maxlength="160">@error('major')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="graduation_year">Tahun lulus</label><input class="form-control" id="graduation_year" name="graduation_year" type="number" min="1950" max="{{ now()->year }}" value="{{ old('graduation_year', $profile?->graduation_year) }}" inputmode="numeric">@error('graduation_year')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide"><label class="form-label" for="education">Catatan pendidikan (opsional)</label><textarea class="form-control" id="education" name="education" rows="3" maxlength="3000" placeholder="Institusi, program studi, dan keterangan tambahan.">{{ old('education', $profile?->education) }}</textarea>@error('education')<span class="field-error">{{ $message }}</span>@enderror</div>
                </div>
            </section>
            <section class="profile-form-section candidate-profile-section">
                <div class="form-section-intro"><span class="section-kicker">03 / PENGALAMAN</span><h2>Riwayat kerja &amp; keahlian</h2><p>Tambahkan pengalaman kerja, keahlian, dan pencapaian yang relevan.</p></div>
                <div class="form-fields">
                    @php
                        $workHistory = old('work_history', $profile?->work_history ?? []);
                        $workHistory = is_array($workHistory) ? $workHistory : [];
                    @endphp
                    @for ($index = 0; $index < 3; $index++)
                        @php($work = is_array($workHistory[$index] ?? null) ? $workHistory[$index] : [])
                        <div class="form-field form-field-wide candidate-work-entry">
                            <span class="form-label">Pengalaman kerja {{ $index + 1 }}</span>
                            <div class="candidate-work-fields">
                                <label class="form-field"><span class="form-label">Nama perusahaan</span><input class="form-control" name="work_history[{{ $index }}][company]" value="{{ old('work_history.'.$index.'.company', $work['company'] ?? '') }}" maxlength="160"></label>
                                <label class="form-field"><span class="form-label">Bagian</span><input class="form-control" name="work_history[{{ $index }}][department]" value="{{ old('work_history.'.$index.'.department', $work['department'] ?? '') }}" maxlength="120"></label>
                                <label class="form-field"><span class="form-label">Masa kerja</span><input class="form-control" name="work_history[{{ $index }}][period]" value="{{ old('work_history.'.$index.'.period', $work['period'] ?? '') }}" maxlength="80" placeholder="Contoh: 2020–2023"></label>
                            </div>
                            @error('work_history.'.$index.'.company')<span class="field-error">{{ $message }}</span>@enderror
                            @error('work_history.'.$index.'.department')<span class="field-error">{{ $message }}</span>@enderror
                            @error('work_history.'.$index.'.period')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endfor
                    <div class="form-field form-field-wide"><label class="form-label" for="skills">Keahlian</label><textarea class="form-control" id="skills" name="skills" rows="3" placeholder="Tulis keahlian, pisahkan dengan koma atau baris baru. Contoh: Excel, Administrasi, Komunikasi">{{ old('skills', implode("\n", $profile?->skills ?? [])) }}</textarea><span class="form-hint">Pisahkan dengan koma atau baris baru agar layanan pencocokan lebih akurat.</span>@error('skills')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide"><label class="form-label" for="experience">Ringkasan pengalaman kerja</label><textarea class="form-control" id="experience" name="experience" rows="4" maxlength="5000" placeholder="Jabatan, perusahaan, periode, dan pencapaian.">{{ old('experience', $profile?->experience) }}</textarea>@error('experience')<span class="field-error">{{ $message }}</span>@enderror</div>
                </div>
            </section>
            <section class="profile-form-section candidate-profile-section">
                <div class="form-section-intro"><span class="section-kicker">04 / KELUARGA</span><h2>Kontak keluarga darurat</h2><p>Informasi ini dienkripsi dan digunakan hanya jika diperlukan dalam kondisi darurat.</p></div>
                <div class="form-fields">
                    <div class="form-field form-field-wide"><label class="form-label" for="mother_name">Nama ibu kandung</label><input class="form-control" id="mother_name" name="mother_name" value="{{ old('mother_name', $profile?->mother_name) }}" maxlength="120">@error('mother_name')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide"><label class="form-label" for="emergency_contact_name">Nama keluarga yang dapat dihubungi</label><input class="form-control" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $profile?->emergency_contact_name) }}" maxlength="120">@error('emergency_contact_name')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field"><label class="form-label" for="emergency_contact_phone">Telepon / HP darurat</label><input class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" type="tel" value="{{ old('emergency_contact_phone', $profile?->emergency_contact_phone) }}" maxlength="32">@error('emergency_contact_phone')<span class="field-error">{{ $message }}</span>@enderror</div>
                    <div class="form-field form-field-wide"><label class="form-label" for="emergency_contact_address">Alamat keluarga darurat</label><textarea class="form-control" id="emergency_contact_address" name="emergency_contact_address" rows="3" maxlength="1000">{{ old('emergency_contact_address', $profile?->emergency_contact_address) }}</textarea>@error('emergency_contact_address')<span class="field-error">{{ $message }}</span>@enderror</div>
                </div>
            </section>
            <section class="profile-form-section candidate-profile-section">
                <div class="form-section-intro"><span class="section-kicker">05 / DOKUMEN</span><h2>CV &amp; berkas pendukung</h2><p>CV, KTP, ijazah, dan berkas pendukung disimpan privat. PDF atau gambar, maksimal 5 MB per berkas.</p></div>
                <div class="form-fields">
                    <div class="form-field form-field-wide">
                        @if ($storedFiles['cv'])
                            <div class="cv-saved"><span class="cv-file-icon">PDF</span><div><strong>CV tersimpan</strong><span>PDF pribadi · <a href="{{ route('profile.cv') }}" target="_blank" rel="noopener">Lihat / cetak</a> · <a href="{{ route('profile.cv', ['download' => 1]) }}">Unduh ↗</a></span></div></div>
                            <label class="privacy-consent-check"><input type="checkbox" name="remove_cv" value="1" data-candidate-remove><span>Hapus CV tersimpan (diabaikan jika CV pengganti diunggah).</span></label>
                        @elseif ($profile?->cv_file_path)
                            <span class="form-hint">CV sebelumnya tidak tersedia di penyimpanan. Silakan unggah ulang CV untuk melamar.</span>
                        @endif
                        <label class="form-label" for="cv">{{ $storedFiles['cv'] ? 'Ganti CV (opsional)' : 'Pilih CV PDF' }}</label>
                        <input class="form-control file-input" id="cv" name="cv" type="file" accept="application/pdf,.pdf">
                        <span class="form-hint">Format PDF, ukuran maksimal 5 MB. File tidak ditampilkan secara publik.</span>
                        @error('cv')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    @foreach ([
                        'ktp_document' => ['column' => 'ktp_file_path', 'label' => 'KTP'],
                        'diploma_document' => ['column' => 'diploma_file_path', 'label' => 'Ijazah'],
                        'certificate_document' => ['column' => 'certificate_file_path', 'label' => 'Sertifikat pendukung'],
                        'other_document' => ['column' => 'other_file_path', 'label' => 'Berkas lain'],
                    ] as $input => $document)
                        <div class="form-field form-field-wide candidate-document-field">
                            <label class="form-label" for="{{ $input }}">{{ $storedFiles[$input] ? 'Ganti '.$document['label'].' (opsional)' : 'Unggah '.$document['label'] }}</label>
                            @if ($profile?->{$document['column']} && ! $storedFiles[$input])
                                <span class="form-hint">Berkas sebelumnya tidak tersedia. Silakan unggah ulang jika masih ingin menggunakannya.</span>
                            @endif
                            @if ($storedFiles[$input])
                                <span class="candidate-document-saved">Berkas sebelumnya tersimpan privat. Unggah file baru jika ingin menggantinya.</span>
                                <label class="privacy-consent-check"><input type="checkbox" name="{{ 'remove_'.$input }}" value="1" data-candidate-remove><span>Hapus {{ $document['label'] }} tersimpan (diabaikan jika file pengganti diunggah).</span></label>
                            @endif
                            <input class="form-control file-input" id="{{ $input }}" name="{{ $input }}" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            <span class="form-hint">Format PDF, JPG, PNG, atau WebP. Maksimal 5 MB per berkas; file disimpan privat.</span>
                            @error($input)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
            <details class="candidate-delete-verification" data-delete-verification @if ($errors->has('current_password') && collect(['remove_cv', 'remove_photo', 'remove_ktp_document', 'remove_diploma_document', 'remove_certificate_document', 'remove_other_document'])->contains(fn ($field) => old($field))) open @endif>
                <summary>Verifikasi penghapusan berkas</summary>
                <p>Untuk melindungi data pribadimu, masukkan kata sandi akun sebelum menghapus berkas tersimpan.</p>
                <div class="form-field">
                    <label class="form-label" for="candidate-delete-password">Kata sandi akun</label>
                    <div class="password-field">
                        <input class="form-control" id="candidate-delete-password" name="current_password" type="password" autocomplete="current-password" data-delete-password>
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-delete-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                            <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.7 10.7 0 0 0 3-.4"/></svg>
                            <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
                        </button>
                    </div>
                    @error('current_password')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </details>
            <div class="profile-form-actions candidate-profile-actions"><a class="text-link" href="{{ route('dashboard') }}">Kembali ke dashboard</a><button class="button button-primary" type="submit" data-profile-save-button>Simpan profil <span aria-hidden="true">↗</span></button></div>
        </form>
        @include('candidate.partials.account-security')
    </div>
@endsection
