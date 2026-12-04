@extends('layouts.hrd', ['title' => 'Inbox HRD — Dashboard HRD'])

@section('hrd-page-title', 'Inbox')

@section('content')
    <div class="hrd-dashboard">
        <section class="hrd-dashboard-intro">
            <div>
                <span class="hrd-intro-kicker">KOMUNIKASI KANDIDAT</span>
                <h1>Inbox &amp; chat</h1>
                <p>Percakapan langsung dengan kandidat berdasarkan lamaran yang masuk.</p>
            </div>
            <span class="hrd-page-count">{{ $threads->total() }} percakapan</span>
        </section>

        <section class="hrd-chat-workspace" aria-label="Inbox kandidat">
            <aside class="hrd-chat-inbox">
                <header class="hrd-inbox-heading">
                    <div><strong>Percakapan</strong><small>Pilih lamaran untuk membalas pesan</small></div>
                    <span>{{ $threads->total() }}</span>
                </header>
                <form class="hrd-inbox-search" method="GET" action="{{ route('hrd.chat.index') }}">
                    <label class="visually-hidden" for="chat-search">Cari kandidat atau posisi</label>
                    <input id="chat-search" name="search" value="{{ $search }}" type="search" placeholder="Cari kandidat atau posisi...">
                    <button type="submit" aria-label="Cari">⌕</button>
                </form>
                <div class="hrd-inbox-list">
                    @forelse ($threads as $thread)
                        <a @class(['hrd-inbox-thread', 'is-selected' => $application?->id === $thread->id]) href="{{ route('hrd.chat.index', ['application' => $thread->id, 'search' => $search ?: null]) }}">
                            @if ($thread->user->candidateProfile?->privacy_consent_at && $thread->user->candidateProfile?->photo_path)
                                <img class="hrd-thread-avatar" src="{{ route('hrd.accounts.photo', $thread->user) }}" alt="">
                            @else
                                <span class="hrd-thread-avatar hrd-thread-initial" aria-hidden="true">{{ str($thread->user->name)->substr(0, 1)->upper() }}</span>
                            @endif
                            <span class="hrd-thread-copy">
                                <strong>{{ $thread->user->name }}</strong>
                                <small>{{ $thread->careerListing->title }}</small>
                                <small>{{ $thread->messages_count }} pesan · {{ $thread->created_at->translatedFormat('d M Y') }}</small>
                            </span>
                            @if ($thread->messages_count > 0)
                                <span class="hrd-thread-indicator" aria-label="Ada pesan"></span>
                            @endif
                        </a>
                    @empty
                        <p class="hrd-inbox-empty">Tidak ada lamaran yang cocok dengan pencarian.</p>
                    @endforelse
                </div>
                <div class="hrd-inbox-pagination">{{ $threads->links() }}</div>
            </aside>

            <section class="hrd-chat-conversation">
                @if ($application)
                    <header class="hrd-conversation-heading">
                        <div>
                            @if ($application->user->candidateProfile?->privacy_consent_at && $application->user->candidateProfile?->photo_path)
                                <img class="hrd-thread-avatar" src="{{ route('hrd.accounts.photo', $application->user) }}" alt="">
                            @else
                                <span class="hrd-thread-avatar hrd-thread-initial" aria-hidden="true">{{ str($application->user->name)->substr(0, 1)->upper() }}</span>
                            @endif
                            <span><strong>{{ $application->user->name }}</strong><small>{{ $application->careerListing->title }} · {{ $application->user->email }}</small></span>
                        </div>
                        <a class="button button-outline button-small" href="{{ route('hrd.accounts.show', $application->user) }}">Profil kandidat</a>
                    </header>
                    <div class="hrd-conversation-messages" aria-live="polite">
                        @forelse ($application->messages as $message)
                            <article @class(['hrd-conversation-message', 'is-own' => $message->sender_id === auth()->id()])>
                                <strong>{{ $message->sender_id === auth()->id() ? 'Anda' : $message->sender->name }}</strong>
                                <p>{{ $message->body }}</p>
                                <small>{{ $message->created_at->translatedFormat('d M Y, H:i') }}</small>
                            </article>
                        @empty
                            <div class="hrd-conversation-empty">
                                <span aria-hidden="true">✉</span>
                                <strong>Belum ada pesan di percakapan ini.</strong>
                                <p>Kirim pesan untuk memulai komunikasi dengan kandidat.</p>
                            </div>
                        @endforelse
                    </div>
                    @if ($errors->any())
                        <div class="form-alert" role="alert">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif
                    <form class="hrd-conversation-form" method="POST" action="{{ route('hrd.chat.messages.store', $application) }}">
                        @csrf
                        <label class="visually-hidden" for="hrd-reply">Balas kandidat</label>
                        <textarea class="form-control" id="hrd-reply" name="body" rows="2" maxlength="2000" required placeholder="Tulis balasan yang jelas dan profesional...">{{ old('body') }}</textarea>
                        <button class="button button-primary button-small" type="submit">Kirim pesan <span aria-hidden="true">↗</span></button>
                    </form>
                    <p class="hrd-conversation-note">Pesan akan terlihat di dashboard kandidat. Maksimal 2.000 karakter.</p>
                @else
                    <div class="hrd-conversation-empty">
                        <span aria-hidden="true">✉</span>
                        <strong>Pilih percakapan</strong>
                        <p>Pilih lamaran di daftar untuk melihat riwayat chat dan membalas kandidat.</p>
                    </div>
                @endif
            </section>
        </section>
    </div>
@endsection
