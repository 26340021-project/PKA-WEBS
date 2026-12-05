<?php

use App\Http\Controllers\ApplicationMessageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CandidateProfileController;
use App\Http\Controllers\CareerHistoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HrdCandidateController;
use App\Http\Controllers\HrdChatController;
use App\Http\Controllers\HrdController;
use App\Http\Controllers\HrdEmployeeController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\JobMatchController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privacy-notice', 'privacy.notice')->name('privacy.notice');
Route::get('/jobs/{careerListing:slug}', [JobController::class, 'show'])->name('jobs.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [AuthController::class, 'showVerifyEmail'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard')->with('status', 'Email berhasil diverifikasi.');
    })->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'sendVerificationNotification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:5,1')->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/lamaran', [DashboardController::class, 'applications'])->name('candidate.applications');
    Route::get('/dashboard/rekomendasi', [DashboardController::class, 'recommendations'])->name('candidate.recommendations');
    Route::get('/riwayat-karier', CareerHistoryController::class)->name('career.history');
    Route::get('/profile', [CandidateProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/edit/verify', [CandidateProfileController::class, 'verifyProfileEdit'])
        ->middleware('throttle:5,1')
        ->name('profile.edit.verify');
    Route::post('/profile/privacy-consent', [CandidateProfileController::class, 'acceptPrivacyNotice'])->name('profile.privacy-consent');
    Route::put('/profile', [CandidateProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [CandidateProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/profile/cv', [CandidateProfileController::class, 'downloadCv'])->name('profile.cv');
    Route::post('/jobs/{careerListing:slug}/apply', [JobApplicationController::class, 'store'])->name('jobs.apply');
    Route::post('/jobs/{careerListing:slug}/match', JobMatchController::class)->name('jobs.match');
    Route::post('/lamaran/{application}/pesan', [ApplicationMessageController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('applications.messages.store');
});

Route::middleware(['auth', 'active.account', 'can:employee'])->prefix('karyawan')->name('employee.')->group(function () {
    Route::get('/absensi', [EmployeeController::class, 'show'])->name('dashboard');
    Route::get('/kontrak', [EmployeeController::class, 'contracts'])->name('contracts');
    Route::get('/bpjs', [EmployeeController::class, 'insurance'])->name('insurance');
    Route::get('/profil', [EmployeeProfileController::class, 'edit'])->name('profile');
    Route::post('/profil/edit/verify', [EmployeeProfileController::class, 'verifyEdit'])
        ->middleware('throttle:5,1')
        ->name('profile.verify');
    Route::put('/profil', [EmployeeProfileController::class, 'update'])->name('profile.update');
    Route::get('/profil/foto', [EmployeeProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/dokumen/{document}', [EmployeeController::class, 'document'])->name('documents.show');
    Route::post('/dokumen/{document}/koreksi', [EmployeeController::class, 'requestCorrection'])
        ->middleware('throttle:5,1')
        ->name('corrections.store');
});

Route::middleware(['auth', 'active.account', 'can:manage-hrd'])->prefix('hrd')->name('hrd.')->group(function () {
    Route::get('/', [HrdController::class, 'index'])->name('dashboard');
    Route::get('/lowongan', [HrdController::class, 'listings'])->name('listings.index');
    Route::post('/lowongan', [HrdController::class, 'storeListing'])->name('listings.store');
    Route::put('/lowongan/{careerListing}', [HrdController::class, 'updateListing'])->name('listings.update');
    Route::delete('/lowongan/{careerListing}', [HrdController::class, 'destroyListing'])->name('listings.destroy');
    Route::get('/lamaran', [HrdController::class, 'applications'])->name('applications.index');
    Route::put('/lamaran/{application}', [HrdController::class, 'updateApplication'])->name('applications.update');
    Route::post('/lamaran/{application}/pesan', [HrdController::class, 'sendMessage'])
        ->middleware('throttle:10,1')
        ->name('applications.messages.store');
    Route::delete('/lamaran/{application}', [HrdController::class, 'destroyApplication'])->name('applications.destroy');
    Route::get('/lamaran/{application}/cv', [HrdController::class, 'downloadResume'])->name('applications.cv');

    Route::get('/chat/{application?}', [HrdChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/{application}/pesan', [HrdChatController::class, 'sendMessage'])
        ->middleware('throttle:10,1')
        ->name('chat.messages.store');

    Route::get('/kandidat', [HrdCandidateController::class, 'index'])->name('accounts.index');
    Route::post('/kandidat', [HrdCandidateController::class, 'store'])->name('accounts.store');
    Route::get('/kandidat/{candidate}', [HrdCandidateController::class, 'show'])->name('accounts.show');
    Route::put('/kandidat/{candidate}', [HrdCandidateController::class, 'update'])->name('accounts.update');
    Route::put('/kandidat/{candidate}/status', [HrdCandidateController::class, 'updateStatus'])->name('accounts.status');
    Route::get('/kandidat/{candidate}/foto', [HrdCandidateController::class, 'photo'])->name('accounts.photo');
    Route::get('/kandidat/{candidate}/cv', [HrdCandidateController::class, 'cv'])->name('accounts.cv');
    Route::get('/kandidat/{candidate}/dokumen/{document}', [HrdCandidateController::class, 'document'])
        ->whereIn('document', ['ktp', 'diploma', 'certificate', 'other'])
        ->name('accounts.documents');

    Route::get('/karyawan', [HrdEmployeeController::class, 'index'])->name('employees.index');
    Route::get('/karyawan/{employee}', [HrdEmployeeController::class, 'show'])->name('employees.show');
    Route::post('/kandidat/{candidate}/promosikan', [HrdEmployeeController::class, 'promote'])->name('employees.promote');
    Route::put('/karyawan/{employee}', [HrdEmployeeController::class, 'update'])->name('employees.update');
    Route::post('/karyawan/{employee}/dokumen', [HrdEmployeeController::class, 'storeDocument'])->name('employees.documents.store');
    Route::put('/karyawan/{employee}/dokumen/{document}', [HrdEmployeeController::class, 'updateDocument'])->name('employees.documents.update');
    Route::delete('/karyawan/{employee}/dokumen/{document}', [HrdEmployeeController::class, 'destroyDocument'])->name('employees.documents.destroy');
    Route::post('/karyawan/{employee}/akhiri-kontrak', [HrdEmployeeController::class, 'endContract'])->name('employees.end-contract');
    Route::get('/karyawan/{employee}/dokumen/{document}', [HrdEmployeeController::class, 'document'])->name('employees.documents.show');
    Route::put('/karyawan/{employee}/koreksi/{correction}', [HrdEmployeeController::class, 'respondToCorrection'])->name('employees.corrections.update');
});
