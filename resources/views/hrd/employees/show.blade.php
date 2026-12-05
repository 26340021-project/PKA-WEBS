@extends('layouts.hrd', ['title' => 'Detail Karyawan — Dashboard HRD'])

@section('hrd-page-title', 'Detail karyawan')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div><span class="hrd-intro-kicker">PORTAL KARYAWAN</span><h1>{{ $employee->name }}</h1><p>{{ $employee->email }} · {{ $record->job_title }}</p></div>
            <a class="button button-outline button-small" href="{{ route('hrd.employees.index') }}">← Kembali ke karyawan</a>
        </section>
        @if ($errors->any())
            <div class="form-alert" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        <section class="dashboard-section hrd-section">
            <div class="hrd-section-heading"><div><span class="section-kicker">DATA KEPEGAWAIAN</span><h2>Jabatan &amp; masa kontrak</h2></div></div>
            <form class="employee-form-grid" method="POST" action="{{ route('hrd.employees.update', $employee) }}">
                @csrf
                @method('PUT')
                <label class="form-field"><span class="form-label">Jabatan</span><input class="form-control" name="job_title" value="{{ old('job_title', $record->job_title) }}" required maxlength="160">@error('job_title')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="form-field"><span class="form-label">Tanggal mulai kerja</span><input class="form-control" name="started_on" type="date" value="{{ old('started_on', $record->started_on->format('Y-m-d')) }}" required>@error('started_on')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="form-field"><span class="form-label">Tanggal akhir kontrak</span><input class="form-control" name="contract_end_on" type="date" value="{{ old('contract_end_on', $record->contract_end_on?->format('Y-m-d')) }}">@error('contract_end_on')<span class="field-error">{{ $message }}</span>@enderror</label>
                <div class="employee-form-actions"><button class="button button-primary button-small" type="submit">Simpan data kerja</button></div>
            </form>
        </section>

        <section class="dashboard-section hrd-section">
            <div class="hrd-section-heading"><div><span class="section-kicker">ARSIP PRIVAT</span><h2>Unggah dokumen kerja</h2><p>PDF dapat dibuka/cetak langsung. Excel dan Word diunduh untuk dibuka dengan aplikasi yang sesuai.</p></div></div>
            <form class="employee-form-grid" method="POST" action="{{ route('hrd.employees.documents.store', $employee) }}" enctype="multipart/form-data">
                @csrf
                <label class="form-field"><span class="form-label">Jenis dokumen</span><select class="form-control" name="category" required><option value="">Pilih jenis</option><option value="attendance" @selected(old('category') === 'attendance')>Arsip absensi</option><option value="contract" @selected(old('category') === 'contract')>Kontrak / PKWT</option><option value="other" @selected(old('category') === 'other')>Berkas tambahan</option></select>@error('category')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="form-field"><span class="form-label">Nama berkas</span><input class="form-control" name="title" value="{{ old('title') }}" required maxlength="160" placeholder="Contoh: Absensi November 2026">@error('title')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="form-field"><span class="form-label">Periode mulai (wajib untuk absensi)</span><input class="form-control" name="period_start" type="date" value="{{ old('period_start') }}">@error('period_start')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="form-field"><span class="form-label">Periode akhir (wajib untuk absensi)</span><input class="form-control" name="period_end" type="date" value="{{ old('period_end') }}">@error('period_end')<span class="field-error">{{ $message }}</span>@enderror</label>
                <label class="form-field employee-form-wide"><span class="form-label">Pilih file</span><input class="form-control file-input" name="file" type="file" accept=".pdf,.xls,.xlsx,.csv,.doc,.docx" required><span class="form-hint">PDF, Excel (XLS/XLSX/CSV), atau Word (DOC/DOCX), maksimal 20 MB. File privat hanya dapat diakses karyawan terkait dan HRD.</span>@error('file')<span class="field-error">{{ $message }}</span>@enderror</label>
                <div class="employee-form-actions"><button class="button button-primary button-small" type="submit">Simpan arsip privat</button></div>
            </form>
        </section>

        <section class="dashboard-section hrd-section">
            <div class="hrd-section-heading"><div><span class="section-kicker">DOKUMEN KARYAWAN</span><h2>Arsip absensi &amp; kontrak</h2></div></div>
            <div class="hrd-employee-documents">
                @forelse ($record->documents as $document)
                    @php($categoryLabels = ['attendance' => 'Absensi', 'contract' => 'Kontrak / PKWT', 'other' => 'Berkas tambahan'])
                    <article class="hrd-employee-document">
                        <div><span class="employee-document-category">{{ $categoryLabels[$document->category] ?? 'Dokumen' }}</span><strong>{{ $document->title }}</strong><small>{{ $document->original_name }} @if ($document->period_start) · {{ $document->period_start->format('d/m/Y') }}–{{ $document->period_end?->format('d/m/Y') }}@endif</small></div>
                        <div class="employee-document-actions">
                            @if (in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true))
                                <a href="{{ route('hrd.employees.documents.show', ['employee' => $employee, 'document' => $document]) }}" target="_blank" rel="noopener">Lihat / cetak</a>
                            @endif
                            <a href="{{ route('hrd.employees.documents.show', ['employee' => $employee, 'document' => $document, 'download' => 1]) }}">Unduh</a>
                        </div>
                    </article>
                @empty
                    <p class="employee-no-corrections">Belum ada dokumen yang diunggah.</p>
                @endforelse
            </div>
        </section>

        <section class="dashboard-section hrd-section">
            <div class="hrd-section-heading"><div><span class="section-kicker">PERMINTAAN PEGAWAI</span><h2>Koreksi absensi</h2></div></div>
            <div class="hrd-correction-list">
                @forelse ($record->correctionRequests as $correction)
                    <article class="hrd-correction-card">
                        <div class="employee-correction-heading"><strong>{{ $correction->document->title }}</strong><span class="employee-correction-status is-{{ $correction->status }}">{{ ['pending' => 'Menunggu HRD', 'resolved' => 'Selesai', 'rejected' => 'Tidak disetujui'][$correction->status] ?? $correction->status }}</span></div>
                        <p>{{ $correction->message }}</p>
                        <form class="employee-form-grid" method="POST" action="{{ route('hrd.employees.corrections.update', ['employee' => $employee, 'correction' => $correction]) }}">
                            @csrf
                            @method('PUT')
                            <label class="form-field"><span class="form-label">Keputusan</span><select class="form-control" name="status" required><option value="resolved" @selected($correction->status === 'resolved')>Selesai</option><option value="rejected" @selected($correction->status === 'rejected')>Tidak disetujui</option></select></label>
                            <label class="form-field employee-form-wide"><span class="form-label">Tanggapan HRD</span><textarea class="form-control" name="hrd_response" rows="2" minlength="3" maxlength="2000" required>{{ old('hrd_response', $correction->hrd_response) }}</textarea>@error('hrd_response')<span class="field-error">{{ $message }}</span>@enderror</label>
                            <div class="employee-form-actions"><button class="button button-primary button-small" type="submit">Kirim tanggapan</button></div>
                        </form>
                    </article>
                @empty
                    <p class="employee-no-corrections">Belum ada permintaan koreksi absensi.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
