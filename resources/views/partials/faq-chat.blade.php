<div class="faq-chat-widget" data-faq-widget>
    <section class="faq-chat-panel" id="faq-chat-panel" data-faq-panel aria-label="Asisten virtual rekrutmen" hidden>
        <header class="faq-chat-header">
            <span class="faq-chat-mark" aria-hidden="true">PKA</span>
            <span><strong>Asisten Virtual</strong><small>FAQ rekrutmen · otomatis</small></span>
            <button class="faq-chat-close" type="button" data-faq-close aria-label="Tutup chat">×</button>
        </header>
        <div class="faq-chat-messages" data-faq-messages aria-live="polite" aria-relevant="additions">
            <p class="faq-chat-message is-bot">Halo! Saya asisten virtual PKA. Saya bisa membantu menjawab pertanyaan umum tentang lowongan dan proses lamaran.</p>
        </div>
        <div class="faq-chat-suggestions" aria-label="Pertanyaan umum">
            <button type="button" data-faq-question="cara melamar">Cara melamar</button>
            <button type="button" data-faq-question="dokumen cv">Dokumen CV</button>
            <button type="button" data-faq-question="cek status">Cek status</button>
        </div>
        <form class="faq-chat-form" data-faq-form>
            <label class="visually-hidden" for="faq-chat-input">Tulis pertanyaan</label>
            <input id="faq-chat-input" data-faq-input type="text" maxlength="300" autocomplete="off" placeholder="Tulis pertanyaan..." required>
            <button type="submit" aria-label="Kirim pertanyaan">↗</button>
        </form>
        <p class="faq-chat-note">Jawaban otomatis; untuk pertanyaan khusus, hubungi tim IT Atau HRD.</p>
    </section>
    <button class="faq-chat-toggle" type="button" data-faq-toggle aria-controls="faq-chat-panel" aria-expanded="false" aria-label="Bantuan rekrutmen" title="Bantuan rekrutmen">
        <img src="{{ asset('images/pka-logo.jpeg') }}" alt="">
    </button>
</div>
