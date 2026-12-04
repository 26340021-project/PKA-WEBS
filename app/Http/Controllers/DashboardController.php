<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user()->role === 'hrd') {
            return redirect()->route('hrd.dashboard');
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

        return view('candidate.dashboard', compact('user', 'applications', 'recommendations'));
    }
}
