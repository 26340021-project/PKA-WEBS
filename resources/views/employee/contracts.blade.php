@extends('layouts.app', ['title' => 'Kontrak Kerja — Karyawan PKA'])

@section('content')
    <div class="employee-portal">
        <div class="breadcrumb"><a href="{{ route('employee.dashboard') }}">Portal karyawan</a><span>/</span><span>Kontrak kerja</span></div>
        <section class="employee-welcome">
            <div><span class="section-kicker">DOKUMEN KERJA</span><h1>Kontrak kerja<span class="heading-dot">.</span></h1><p>Detail masa kerja dan dokumen kontrak yang dibagikan HRD.</p></div>
            <span class="employee-welcome-mark" aria-hidden="true">▤</span>
        </section>

        <section class="employee-contract-card candidate-panel">
            <div class="employee-contract-heading"><span class="section-kicker">INFORMASI PEKERJAAN</span><span class="employee-active-pill"><i></i> Karyawan</span></div>
            <div class="employee-facts">
                <div><span>Nama</span><strong>{{ auth()->user()->name }}</strong></div>
                <div><span>Jabatan</span><strong>{{ $record->job_title }}</strong></div>
                <div><span>Tanggal mulai</span><strong>{{ $record->started_on->translatedFormat('d M Y') }}</strong></div>
                <div><span>Akhir kontrak</span><strong>{{ $record->contract_end_on?->translatedFormat('d M Y') ?? 'Belum diinformasikan' }}</strong></div>
            </div>
            @if (! $record->documents->isNotEmpty() || ! $record->contract_end_on)
                <p class="employee-prompt">Detail atau berkas kontrak belum tersedia lengkap. <a href="mailto:{{ config('careers.hrd_email') }}?subject=Informasi%20kontrak%20kerja">Hubungi HRD</a> untuk memperoleh informasi.</p>
            @endif
        </section>

        <section class="employee-documents-section">
            <div class="employee-section-heading"><div><span class="section-kicker">ARSIP PRIVAT</span><h2>Dokumen kontrak</h2><p>Hanya Anda dan HRD yang dapat mengakses dokumen ini.</p></div></div>
            <div class="employee-document-grid">
                @forelse ($record->documents as $document)
                    @php($inlinePreview = in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true))
                    <article class="employee-document-card">
                        <div class="employee-document-icon" aria-hidden="true">▤</div>
                        <div class="employee-document-copy">
                            <span class="employee-document-category">Kontrak / PKWT</span>
                            <h3>{{ $document->title }}</h3>
                            <p>{{ $document->original_name }}</p>
                            <div class="employee-document-actions">
                                @if ($inlinePreview)<a href="{{ route('employee.documents.show', $document) }}" target="_blank" rel="noopener">Lihat / cetak</a>@endif
                                <a href="{{ route('employee.documents.show', ['document' => $document, 'download' => 1]) }}">Unduh berkas</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="employee-empty-state"><span aria-hidden="true">▤</span><h3>Belum ada dokumen kontrak</h3><p>HRD akan membagikan dokumen kontrak melalui portal ini.</p><a href="mailto:{{ config('careers.hrd_email') }}?subject=Permintaan%20dokumen%20kontrak">Hubungi HRD</a></div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
