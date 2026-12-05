@extends('layouts.app', ['title' => 'Riwayat Karier — Portal PKA'])

@section('content')
    <div class="employee-portal career-history-page">
        <div class="breadcrumb"><a href="{{ auth()->user()->role === 'employee' ? (auth()->user()->employeeRecord?->terminated_on && ! auth()->user()->employeeRecord->terminated_on->isFuture() ? route('career.history') : route('employee.dashboard')) : route('dashboard') }}">Portal saya</a><span>/</span><span>Riwayat karier</span></div>
        <section class="employee-welcome">
            <div><span class="section-kicker">PERJALANAN KARIER</span><h1>Riwayat karier<span class="heading-dot">.</span></h1><p>Linimasa aktivitas akun, proses lamaran, dan perjalanan kerja Anda.</p></div>
            <span class="employee-welcome-mark" aria-hidden="true">◷</span>
        </section>

        <section class="career-history-timeline">
            @forelse ($events as $month => $monthEvents)
                <div class="career-history-month">
                    <h2>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y') }}</h2>
                    <div class="career-history-list">
                        @foreach ($monthEvents as $event)
                            <article class="career-history-event">
                                <span class="career-history-marker" aria-hidden="true"></span>
                                <time datetime="{{ $event->occurred_at->toIso8601String() }}">{{ $event->occurred_at->translatedFormat('d M Y · H:i') }}</time>
                                <h3>{{ $event->title }}</h3>
                                @if ($event->application?->careerListing)
                                    <p class="career-history-job">{{ $event->application->careerListing->title }}</p>
                                @endif
                                @if ($event->description)<p>{{ $event->description }}</p>@endif
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="employee-empty-state"><span aria-hidden="true">◷</span><h3>Riwayat belum tersedia</h3><p>Aktivitas perjalanan karier akan tercatat dan tampil di halaman ini.</p></div>
            @endforelse
        </section>
        @if (auth()->user()->role === 'employee')
            @include('candidate.partials.account-security')
        @endif
    </div>
@endsection
