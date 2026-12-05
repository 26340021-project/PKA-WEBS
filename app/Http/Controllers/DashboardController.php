<?php

namespace App\Http\Controllers;

use App\Models\CandidateProfile;
use App\Services\CandidateRecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends Controller
{
    public function __construct(private CandidateRecommendationService $recommendationService) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->role === 'hrd') {
            return redirect()->route('hrd.dashboard');
        }
        if ($request->user()->role === 'employee') {
            $terminatedOn = $request->user()->employeeRecord?->terminated_on;

            return redirect()->route($terminatedOn && $terminatedOn->lte(today())
                ? 'career.history'
                : 'employee.dashboard');
        }
        abort_unless($request->user()->role === 'candidate', Response::HTTP_FORBIDDEN);

        $user = $request->user()->load('candidateProfile');
        $profile = $user->candidateProfile;
        $recommendationCount = 0;
        if ($profile?->privacy_consent_at) {
            $recommendationCount = $this->recommendationService->sync($user, $profile->skills ?? []);
        }
        $applications = $request->user()
            ->applications()
            ->with(['careerListing', 'messages.sender'])
            ->latest()
            ->paginate(3);
        $recommendations = $profile?->privacy_consent_at
            ? $user->jobRecommendations()
                ->whereHas('careerListing', fn ($query) => $query->published())
                ->with('careerListing')
                ->orderByDesc('match_score')
                ->latest('updated_at')
                ->limit(3)
                ->get()
            : collect();
        $hasStoredCv = (bool) ($profile?->cv_file_path
            && Storage::disk(config('filesystems.private'))->exists($profile->cv_file_path));
        $hasStoredPhoto = (bool) ($profile?->photo_path
            && Storage::disk(config('filesystems.private'))->exists($profile->photo_path));
        $profileCompletionItems = CandidateProfile::completionItems($profile, $hasStoredCv);
        $missingProfileItems = array_values(array_filter(
            $profileCompletionItems,
            fn (array $item) => ! $item['complete'],
        ));
        $profileCompletionPercent = (int) round(
            (count($profileCompletionItems) - count($missingProfileItems)) / count($profileCompletionItems) * 100,
        );
        $isProfileComplete = $missingProfileItems === [];
        $applicationCount = $user->applications()->count();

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
            'applicationCount',
            'recommendationCount',
        ));
    }

    public function applications(Request $request): View
    {
        $this->ensureCandidate($request);
        $applications = $request->user()
            ->applications()
            ->with(['careerListing', 'messages.sender'])
            ->latest()
            ->paginate(8);

        return view('candidate.applications', compact('applications'));
    }

    public function recommendations(Request $request): View
    {
        $this->ensureCandidate($request);
        $user = $request->user()->load('candidateProfile');
        if ($user->candidateProfile?->privacy_consent_at) {
            $this->recommendationService->sync($user, $user->candidateProfile->skills ?? []);
        }
        $recommendations = $user->jobRecommendations()
            ->whereHas('careerListing', fn ($query) => $query->published())
            ->when(! $user->candidateProfile?->privacy_consent_at, fn ($query) => $query->whereRaw('1 = 0'))
            ->with('careerListing')
            ->orderByDesc('match_score')
            ->latest('updated_at')
            ->paginate(8);

        return view('candidate.recommendations', compact('recommendations'));
    }

    private function ensureCandidate(Request $request): void
    {
        abort_unless($request->user()->role === 'candidate', Response::HTTP_FORBIDDEN);
    }
}
