<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
            'cf-turnstile-response' => ['required', 'string', 'max:2048'],
        ]);

        if (! $this->verifyTurnstile($request, $data['cf-turnstile-response'])) {
            return back()
                ->withErrors(['cf-turnstile-response' => 'Verifikasi CAPTCHA gagal. Silakan coba lagi.'])
                ->onlyInput('name', 'email');
        }

        unset($data['cf-turnstile-response']);
        $data['name'] = Str::upper($data['name']);
        $user = User::create($data);
        $user->forceFill(['role' => 'candidate'])->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('status', 'Akun berhasil dibuat. Lengkapi profil dan CV Anda.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'cf-turnstile-response' => ['required', 'string', 'max:2048'],
        ]);
        $captchaToken = $credentials['cf-turnstile-response'];
        unset($credentials['cf-turnstile-response']);
        $credentials['is_active'] = true;
        $key = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $ipKey = 'login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 20)) {
            $blockedKey = RateLimiter::tooManyAttempts($key, 5) ? $key : $ipKey;

            return back()
                ->withErrors(['email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($blockedKey).' detik.'])
                ->onlyInput('email');
        }

        if (! $this->verifyTurnstile($request, $captchaToken)) {
                return back()
                    ->withErrors(['cf-turnstile-response' => 'Verifikasi CAPTCHA gagal. Silakan coba lagi.'])
                    ->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($ipKey, 60);

            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        RateLimiter::clear($ipKey);
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->role === 'hrd' ? route('hrd.dashboard') : route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function verifyTurnstile(Request $request, string $token): bool
    {
        $secret = config('services.turnstile.secret_key');
        if (! is_string($secret) || $secret === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return false;
        }

        return $response->successful()
            && $response->json('success') === true
            && $response->json('hostname') === $request->getHost();
    }
}
