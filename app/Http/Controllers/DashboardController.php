<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->role === 'hrd') {
            return redirect()->route('hrd.dashboard');
        }
        if ($request->user()->role === 'employee') {
            return redirect()->route('employee.dashboard');
        }

        $user = $request->user()->load('candidateProfile');
        $applications = $request->user()
            ->applications()
            ->with(['careerListing', 'messages.sender'])
            ->latest()
            ->paginate(5);
        $recommendations = $request->user()
            ->jobRecommendations()
            ->whereHas('careerListing', fn ($query) => $query->published())
            ->with('careerListing')
            ->orderByDesc('match_score')
            ->latest('updated_at')
            ->limit(5)
            ->get();
        $profile = $user->candidateProfile;
        $hasStoredCv = (bool) ($profile?->cv_file_path
            && Storage::disk(config('filesystems.private'))->exists($profile->cv_file_path));
        $hasStoredPhoto = (bool) ($profile?->photo_path
            && Storage::disk(config('filesystems.private'))->exists($profile->photo_path));
        $profileCompletionItems = [
            ['label' => 'Nomor telepon', 'complete' => filled($profile?->phone)],
            ['label' => 'Domisili', 'complete' => filled($profile?->location)],
            ['label' => 'Headline profesional', 'complete' => filled($profile?->headline)],
            ['label' => 'Ringkasan diri', 'complete' => filled($profile?->summary)],
            ['label' => 'Pendidikan terakhir', 'complete' => filled($profile?->last_education)],
            ['label' => 'Keahlian', 'complete' => ! empty($profile?->skills)],
            ['label' => 'Pengalaman kerja', 'complete' => filled($profile?->experience)],
            ['label' => 'CV', 'complete' => $hasStoredCv],
        ];
        $missingProfileItems = array_values(array_filter(
            $profileCompletionItems,
            fn (array $item) => ! $item['complete'],
        ));
        $profileCompletionPercent = (int) round(
            (count($profileCompletionItems) - count($missingProfileItems)) / count($profileCompletionItems) * 100,
        );
        $isProfileComplete = $missingProfileItems === [];

        return view('candidate.dashboard', compact(
            'user',
            'applications',
            'recommendations',
            'profile',
            'missingProfileItems',
            'profileCompletionPercent',
            'isProfileComplete',
            'hasStoredCv',
            'hasStoredPhoto',
        ));
    }
}
