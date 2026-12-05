@extends('layouts.app', ['title' => 'BPJS — Karyawan PKA'])

@section('content')
    <div class="employee-portal">
        <div class="breadcrumb"><a href="{{ route('employee.dashboard') }}">Portal karyawan</a><span>/</span><span>Arsip BPJS</span></div>
        <section class="employee-welcome">
            <div><span class="section-kicker">ARSIP KEANGGOTAAN</span><h1>BPJS &amp; BPJS TK<span class="heading-dot">.</span></h1><p>Kartu dan dokumen kepesertaan yang dikelola HRD.</p></div>
            <span class="employee-welcome-mark" aria-hidden="true">＋</span>
        </section>

        <section class="employee-private-note"><strong>Arsip privat</strong><p>Informasi nomor kepesertaan hanya ditampilkan pada berkas yang dibagikan HRD. Dokumen tidak dipublikasikan dan hanya dapat diakses oleh Anda serta HRD.</p></section>

        @foreach (['bpjs' => 'BPJS Kesehatan', 'bpjs_tk' => 'BPJS Ketenagakerjaan'] as $category => $label)
            @php($documents = $record->documents->where('category', $category))
            <section class="employee-documents-section">
                <div class="employee-section-heading"><div><span class="section-kicker">DOKUMEN PRIVAT</span><h2>{{ $label }}</h2></div></div>
                <div class="employee-document-grid">
                    @forelse ($documents as $document)
                        @php($inlinePreview = in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true))
                        <article class="employee-document-card">
                            <div class="employee-document-icon" aria-hidden="true">＋</div>
                            <div class="employee-document-copy">
                                <span class="employee-document-category">{{ $label }}</span>
                                <h3>{{ $document->title }}</h3>
                                <p>{{ $document->original_name }}</p>
                                <div class="employee-document-actions">
                                    @if ($inlinePreview)<a href="{{ route('employee.documents.show', $document) }}" target="_blank" rel="noopener">Lihat / cetak</a>@endif
                                    <a href="{{ route('employee.documents.show', ['document' => $document, 'download' => 1]) }}">Unduh berkas</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="employee-empty-state"><span aria-hidden="true">＋</span><h3>Belum ada arsip {{ $label }}</h3><p>Dokumen akan muncul setelah HRD mengunggahnya.</p><a href="mailto:{{ config('careers.hrd_email') }}?subject=Informasi%20{{ rawurlencode($label) }}">Hubungi HRD</a></div>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
@endsection
