<article class="application-row candidate-application">
    <div class="job-monogram">{{ str($application->careerListing->department)->substr(0, 1)->upper() }}</div>
    <div class="application-title candidate-application-title">
        <span>{{ $application->careerListing->department }} <span>·</span> {{ $application->careerListing->location }}</span>
        <h3><a href="{{ route('jobs.show', $application->careerListing) }}">{{ $application->careerListing->title }}</a></h3>
        <small>Dikirim {{ $application->created_at->translatedFormat('d F Y') }}</small>
    </div>
    <div class="candidate-application-status">
        <small>STATUS PROSES</small>
        <span @class(['status-pill', 'status-review' => $application->status === 'under_review', 'status-shortlisted' => $application->status === 'shortlisted', 'status-rejected' => $application->status === 'rejected'])>
            {{ ['submitted' => 'Terkirim', 'under_review' => 'Sedang ditinjau', 'in_process' => 'Sedang diproses', 'shortlisted' => 'Tahap berikutnya', 'accepted' => 'Diterima', 'rejected' => 'Belum sesuai'][$application->status] ?? 'Terkirim' }}
        </span>
    </div>
    @if ($showMessages ?? true)
    <div class="application-chat candidate-application-chat">
        <strong>Pesan dengan HRD</strong>
        <div class="application-chat-messages" aria-live="polite">
            @forelse ($application->messages as $message)
                <p>
                    <b>{{ $message->sender_id === auth()->id() ? 'Anda' : 'HRD' }}</b>
                    <span>{{ $message->body }}</span>
                    <small>{{ $message->created_at->translatedFormat('d M Y, H:i') }}</small>
                </p>
            @empty
                <p class="application-chat-empty">Belum ada pesan. Anda dapat menghubungi HRD melalui formulir ini.</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('applications.messages.store', $application) }}">
            @csrf
            <label class="visually-hidden" for="candidate-message-{{ $application->id }}">Pesan untuk HRD</label>
            <textarea class="form-control" id="candidate-message-{{ $application->id }}" name="body" rows="2" maxlength="2000" required placeholder="Tulis pesan untuk HRD..."></textarea>
            @error('body')<span class="field-error">{{ $message }}</span>@enderror
            <button class="button button-outline button-small" type="submit">Kirim pesan</button>
        </form>
    </div>
    @endif
    <a class="row-arrow candidate-row-arrow" href="{{ route('jobs.show', $application->careerListing) }}" aria-label="Lihat posisi">↗</a>
</article>
