@extends('layouts.app', ['title' => 'Absensi & Kontrak — Karyawan PKA'])

@section('content')
    <div class="employee-portal">
        <div class="breadcrumb"><a href="{{ route('home') }}">Portal karier</a><span>/</span><span>Absensi</span></div>
        <section class="employee-welcome">
            <div>
                <span class="section-kicker">PORTAL KARYAWAN</span>
                <h1>Halo, {{ str(auth()->user()->name)->before(' ') }}<span class="heading-dot">.</span></h1>
                <p>Arsip absensi dan permintaan koreksi Anda tersimpan dengan aman di sini.</p>
            </div>
            <span class="employee-welcome-mark" aria-hidden="true">✦</span>
        </section>

        <section class="employee-contract-card candidate-panel employee-attendance-summary">
            <div class="employee-contract-heading"><span class="section-kicker">STATUS KERJA</span><span class="employee-active-pill"><i></i> Karyawan</span></div>
            <div class="employee-facts">
                <div><span>Jabatan</span><strong>{{ $record->job_title }}</strong></div>
                <div><span>Tanggal mulai</span><strong>{{ $record->started_on->translatedFormat('d M Y') }}</strong></div>
            </div>
        </section>

        @if ($errors->any())
            <div class="form-alert" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif

        <section class="employee-documents-section">
            <div class="employee-section-heading"><div><span class="section-kicker">ARSIP PRIBADI</span><h2>Arsip absensi<span class="heading-dot">.</span></h2><p>PDF dapat dibuka dan dicetak langsung. Dokumen Excel/Word tersedia untuk diunduh.</p></div></div>
            <div class="employee-document-grid">
                @forelse ($record->documents as $document)
                    @php
                        $inlinePreview = in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true);
                    @endphp
                    <article class="employee-document-card">
                        <div class="employee-document-icon" aria-hidden="true">◷</div>
                        <div class="employee-document-copy">
                            <span class="employee-document-category">Arsip absensi</span>
                            <h3>{{ $document->title }}</h3>
                            @if ($document->period_start)
                                <p>{{ $document->period_start->translatedFormat('d M Y') }} — {{ $document->period_end?->translatedFormat('d M Y') }}</p>
                            @else
                                <p>{{ $document->original_name }}</p>
                            @endif
                            <div class="employee-document-actions">
                                @if ($inlinePreview)
                                    <a href="{{ route('employee.documents.show', $document) }}" target="_blank" rel="noopener">Lihat / cetak</a>
                                @endif
                                <a href="{{ route('employee.documents.show', ['document' => $document, 'download' => 1]) }}">Unduh berkas</a>
                            </div>
                        </div>
                        @if ($document->category === 'attendance')
                            <form class="employee-correction-form" method="POST" action="{{ route('employee.corrections.store', $document) }}">
                                @csrf
                                <label class="form-label" for="correction-{{ $document->id }}">Minta koreksi absensi</label>
                                <textarea class="form-control" id="correction-{{ $document->id }}" name="message" rows="2" minlength="10" maxlength="2000" required placeholder="Jelaskan tanggal dan informasi yang perlu diperiksa."></textarea>
                                @error('message')<span class="field-error">{{ $message }}</span>@enderror
                                <button class="button button-outline button-small" type="submit">Kirim permintaan</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="employee-empty-state"><span aria-hidden="true">✧</span><h3>Belum ada arsip absensi</h3><p>Arsip akan tampil di sini setelah HRD mengunggahnya.</p><a href="mailto:{{ config('careers.hrd_email') }}?subject=Permintaan%20arsip%20absensi">Hubungi HRD</a></div>
                @endforelse
            </div>
        </section>

        <section class="employee-corrections-section">
            <div class="employee-section-heading"><div><span class="section-kicker">STATUS TINDAK LANJUT</span><h2>Permintaan koreksi absensi</h2></div></div>
            <div class="employee-correction-list">
                @forelse ($record->correctionRequests as $correction)
                    <article class="employee-correction-item">
                        <div class="employee-correction-heading"><strong>{{ $correction->document->title }}</strong><span class="employee-correction-status is-{{ $correction->status }}">{{ ['pending' => 'Menunggu HRD', 'resolved' => 'Selesai', 'rejected' => 'Tidak disetujui'][$correction->status] ?? $correction->status }}</span></div>
                        <p>{{ $correction->message }}</p>
                        @if ($correction->hrd_response)<div class="employee-hrd-response"><strong>Tanggapan HRD</strong><p>{{ $correction->hrd_response }}</p></div>@endif
                        <small>Dikirim {{ $correction->created_at->translatedFormat('d M Y H:i') }}</small>
                    </article>
                @empty
                    <p class="employee-no-corrections">Belum ada permintaan koreksi absensi.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
