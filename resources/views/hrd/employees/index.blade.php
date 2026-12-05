@extends('layouts.hrd', ['title' => 'Karyawan — Dashboard HRD'])

@section('hrd-page-title', 'Karyawan')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div><span class="hrd-intro-kicker">PEOPLE &amp; CULTURE</span><h1>Data karyawan</h1><p>Kelola informasi kerja, dokumen kontrak, arsip absensi, dan permintaan koreksi.</p></div>
            <span class="employee-active-pill"><i></i> {{ $employees->total() }} karyawan</span>
        </section>
        <div class="hrd-employee-list">
            @forelse ($employees as $employee)
                <a class="hrd-employee-row" href="{{ route('hrd.employees.show', $employee) }}">
                    <span class="hrd-avatar">{{ str($employee->name)->substr(0, 1)->upper() }}</span>
                    <span class="hrd-employee-copy"><strong>{{ $employee->name }}</strong><small>{{ $employee->employeeRecord?->job_title }} · Mulai {{ $employee->employeeRecord?->started_on?->translatedFormat('d M Y') }}</small></span>
                    <span class="hrd-employee-contract">{{ $employee->employeeRecord?->contract_end_on ? 'Kontrak s.d. '.$employee->employeeRecord->contract_end_on->translatedFormat('d M Y') : 'Tanpa tanggal akhir' }}@if ($employee->employeeRecord?->correctionRequests?->isNotEmpty()) · {{ $employee->employeeRecord->correctionRequests->count() }} koreksi@else @endif</span>
                    <span class="hrd-employee-arrow" aria-hidden="true">↗</span>
                </a>
            @empty
                <div class="employee-empty-state"><span aria-hidden="true">✧</span><h3>Belum ada karyawan</h3><p>Kandidat yang dipromosikan akan muncul di daftar ini.</p></div>
            @endforelse
        </div>
        {{ $employees->links() }}
    </div>
@endsection
