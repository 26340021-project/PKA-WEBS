@extends('layouts.hrd', ['title' => 'Lamaran Kandidat — Dashboard HRD'])

@section('hrd-page-title', 'Lamaran')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div>
                <span class="hrd-intro-kicker">PIPELINE REKRUTMEN</span>
                <h1>Lamaran kandidat</h1>
                <p>Tinjau profil, persyaratan, CV, dan keputusan untuk setiap kandidat.</p>
            </div>
            <span class="hrd-page-count">{{ $applications->total() }} lamaran</span>
        </section>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="dashboard-section hrd-section">
            <div class="hrd-section-heading">
                <div><span class="section-kicker">TINJAUAN KANDIDAT</span><h2>Semua lamaran<span class="heading-dot">.</span></h2><p>Perbarui status atau lanjutkan percakapan melalui inbox.</p></div>
                <span class="hrd-section-mark" aria-hidden="true">↗</span>
            </div>
            @forelse ($applications as $application)
                @php
                    $candidate = $application->user;
                    $profile = $candidate->candidateProfile;
                    $hasPrivacyConsent = (bool) $profile?->privacy_consent_at;
                    $whatsapp = $hasPrivacyConsent ? preg_replace('/\D+/', '', $profile?->phone ?? '') : '';
                    if (str_starts_with($whatsapp, '0')) {
                        $whatsapp = '62'.substr($whatsapp, 1);
                    } elseif ($whatsapp !== '' && ! str_starts_with($whatsapp, '62')) {
                        $whatsapp = '62'.$whatsapp;
                    }
                    $statusLabels = [
                        'submitted' => 'Lamaran terkirim',
                        'under_review' => 'Sedang ditinjau',
                        'in_process' => 'Sedang diproses',
                        'shortlisted' => 'Tahap berikutnya',
                        'accepted' => 'Diterima',
                        'rejected' => 'Belum sesuai',
                    ];
                @endphp
                <article class="hrd-card hrd-application">
                    <div class="hrd-candidate-heading">
                        <div class="hrd-candidate-identity">
                            @if ($hasPrivacyConsent && $profile?->photo_path)
                                <img class="hrd-candidate-photo" src="{{ route('hrd.accounts.photo', $candidate) }}" alt="Foto {{ $candidate->name }}">
                            @else
                                <span class="hrd-candidate-photo hrd-candidate-initial" aria-hidden="true">{{ str($candidate->name)->substr(0, 1)->upper() }}</span>
                            @endif
                            <div>
                                <span class="section-kicker">{{ $application->careerListing->department }} · {{ $application->careerListing->title }}</span>
                                <h3>{{ $candidate->name }}</h3>
                                <p>{{ $candidate->email }} · Dikirim {{ $application->created_at->translatedFormat('d F Y') }}</p>
                            </div>
                        </div>
                        @if ($hasPrivacyConsent)
                            <a class="button button-outline button-small" href="{{ route('hrd.applications.cv', $application) }}" target="_blank" rel="noopener">Lihat / cetak CV saat melamar</a>
                            <a class="button button-outline button-small" href="{{ route('hrd.applications.cv', ['application' => $application, 'download' => 1]) }}">Unduh CV</a>
                        @endif
                    </div>

                    @if ($hasPrivacyConsent && ($profile?->headline || $profile?->location || $profile?->phone))
                        <div class="hrd-candidate-facts">
                            @if ($profile?->headline)<span>{{ $profile->headline }}</span>@endif
                            @if ($profile?->location)<span>{{ $profile->location }}</span>@endif
                            @if ($profile?->phone)<span>{{ $profile->phone }}</span>@endif
                        </div>
                    @endif
                    @if ($hasPrivacyConsent && $profile?->skills)
                        <div class="hrd-candidate-skills" aria-label="Keahlian kandidat">
                            @foreach ($profile->skills as $skill)
                                <span>{{ $skill }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($hasPrivacyConsent && $application->cover_letter)
                        <p class="hrd-cover-letter">{{ $application->cover_letter }}</p>
                    @endif

                    <div class="hrd-contact-actions">
                        @php($emailSubject = 'Lamaran: '.$application->careerListing->title)
                        <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to={{ rawurlencode($candidate->email) }}&amp;su={{ rawurlencode($emailSubject) }}" target="_blank" rel="noopener noreferrer" data-candidate-email-open>Tulis email di Gmail ↗</a>
                        <a href="mailto:{{ $candidate->email }}?subject={{ rawurlencode($emailSubject) }}" data-candidate-email-open>Buka aplikasi email</a>
                        <button class="hrd-copy-email" type="button" data-copy-candidate-email="{{ $candidate->email }}">Salin alamat email</button>
                        <span class="hrd-email-feedback" data-candidate-email-feedback role="status" aria-live="polite"></span>
                        @if ($whatsapp)
                            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Halo '.$candidate->name.', saya menghubungi Anda terkait lamaran posisi '.$application->careerListing->title.'.') }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                        @else
                            <span>Nomor WhatsApp belum diisi</span>
                        @endif
                        <a href="{{ route('hrd.chat.index', $application) }}">Buka percakapan</a>
                        <a href="{{ route('hrd.accounts.show', $candidate) }}">Profil lengkap</a>
                    </div>

                    <form class="hrd-status-form" method="POST" action="{{ route('hrd.applications.update', $application) }}">
                        @csrf
                        @method('PUT')
                        <label class="form-label" for="status-{{ $application->id }}">Status kandidat</label>
                        <select class="form-control" id="status-{{ $application->id }}" name="status">
                            @foreach ($statusLabels as $value => $label)
                                <option value="{{ $value }}" @selected($application->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="button button-dark button-small" type="submit">Simpan &amp; kirim email</button>
                    </form>

                    <form method="POST" action="{{ route('hrd.applications.destroy', $application) }}" onsubmit="return confirm('Hapus data lamaran ini secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button class="hrd-delete" type="submit">Hapus lamaran</button>
                    </form>
                </article>
            @empty
                <div class="empty-state"><h3>Belum ada lamaran.</h3><p>Lamaran kandidat akan muncul di halaman ini setelah dikirim.</p></div>
            @endforelse
            <div class="pagination-wrap">{{ $applications->links() }}</div>
        </section>
    </div>
@endsection
