<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationSubmitted;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\CareerListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class JobApplicationController extends Controller
{
    public function store(Request $request, CareerListing $careerListing): RedirectResponse
    {
        abort_unless($request->user()->role === 'candidate', 403);
        if ($careerListing->status !== 'published' || ($careerListing->deadline && $careerListing->deadline->lt(today()))) {
            abort(404);
        }

        $profile = $request->user()->candidateProfile;
        if (! $profile?->cv_file_path
            || ! Storage::disk(config('filesystems.private'))->exists($profile->cv_file_path)) {
            return redirect()->route('profile.edit')
                ->withErrors(['cv' => 'CV belum tersedia. Silakan unggah kembali CV PDF sebelum mengirim lamaran.']);
        }

        $data = $request->validate([
            'cover_letter' => ['required', 'string', 'min:30', 'max:3000'],
            'privacy_consent' => ['accepted'],
            'privacy_notice_version' => ['required', 'in:'.CandidateProfile::PRIVACY_NOTICE_VERSION],
        ]);

        if ($careerListing->applications()->where('user_id', $request->user()->id)->exists()) {
            return back()->withErrors(['application' => 'Anda sudah melamar posisi ini.']);
        }

        $application = DB::transaction(function () use ($data, $careerListing, $profile, $request) {
            $profile->forceFill([
                'privacy_consent_at' => now(),
                'privacy_notice_version' => CandidateProfile::PRIVACY_NOTICE_VERSION,
            ])->save();

            $application = Application::create([
                'user_id' => $request->user()->id,
                'career_listing_id' => $careerListing->id,
                'status' => 'submitted',
                'cover_letter' => $data['cover_letter'],
                'resume_path' => $profile->cv_file_path,
            ]);

            $request->user()->careerHistoryEvents()->create([
                'application_id' => $application->id,
                'event_type' => 'application_submitted',
                'title' => 'Lamaran dikirim',
                'description' => 'Lamaran untuk posisi '.$careerListing->title.' berhasil diterima oleh sistem.',
                'occurred_at' => now(),
            ]);

            return $application;
        });

        Mail::to(config('careers.hrd_email'))->send(new ApplicationSubmitted($application));

        return redirect()->route('dashboard')->with('status', 'Lamaran berhasil dikirim. Anda dapat memantau statusnya di dashboard.');
    }
}
