<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password as PasswordBroker;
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
        $user->sendEmailVerificationNotification();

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

        $authenticatedUser = Auth::user();
        $dashboard = match (true) {
            $authenticatedUser->role === 'hrd' => route('hrd.dashboard'),
            $authenticatedUser->role === 'employee'
                && $authenticatedUser->employeeRecord?->terminated_on?->lte(today()) => route('career.history'),
            $authenticatedUser->role === 'employee' => route('employee.profile'),
            default => route('dashboard'),
        };

        return redirect()->intended($dashboard);
    }

    public function logout(Request $request): RedirectResponse
    {
        if (in_array($request->user()->role, ['candidate', 'employee'], true)) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ], [
                'current_password.required' => 'Masukkan kata sandi untuk keluar dari akun.',
                'current_password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = PasswordBroker::sendResetLink($request->only('email'));

        return $status === PasswordBroker::RESET_LINK_SENT
            ? back()->with('status', 'Tautan pemulihan kata sandi telah dikirim.')
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email tersebut tidak ditemukan.']);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        return $status === PasswordBroker::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui.')
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
    }

    public function showVerifyEmail(Request $request): RedirectResponse|View
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function sendVerificationNotification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Tautan verifikasi baru telah dikirim.');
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
