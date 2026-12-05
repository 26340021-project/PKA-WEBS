<details class="candidate-account-security" @if ($errors->has('current_password') && ! collect(['remove_cv', 'remove_photo', 'remove_ktp_document', 'remove_diploma_document', 'remove_certificate_document', 'remove_other_document'])->contains(fn ($field) => old($field))) open @endif>
    <summary>Keamanan akun &amp; keluar</summary>
    <p>Konfirmasi kata sandi untuk mengakhiri sesi dan keluar dari akun Anda.</p>
    <form method="POST" action="{{ route('logout') }}" data-no-loading>
        @csrf
        <label class="form-label" for="candidate-logout-password">Kata sandi akun</label>
        <div class="password-field">
            <input class="form-control" id="candidate-logout-password" name="current_password" type="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" data-password-toggle aria-controls="candidate-logout-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" aria-pressed="false">
                <svg class="password-icon-show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="password-icon-hide" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7s-3.5 7-10 7a10.7 10.7 0 0 1-3-.4"/></svg>
                <span class="visually-hidden" data-password-toggle-label>Tampilkan kata sandi</span>
            </button>
        </div>
        @if ($errors->has('current_password') && ! collect(['remove_cv', 'remove_photo', 'remove_ktp_document', 'remove_diploma_document', 'remove_certificate_document', 'remove_other_document'])->contains(fn ($field) => old($field)))
            <span class="field-error">{{ $errors->first('current_password') }}</span>
        @endif
        <button class="button button-outline candidate-logout-button" type="submit">Keluar dari akun</button>
    </form>
</details>
