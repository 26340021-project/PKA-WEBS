<?php

namespace App\Http\Controllers;

use App\Models\CareerListing;

class JobController extends Controller
{
    public function show(CareerListing $careerListing)
    {
        abort_unless($careerListing->status === 'published', 404);
        abort_if($careerListing->deadline && $careerListing->deadline->lt(today()), 404);

        $careerListing->loadCount('applications');
        $hasApplied = auth()->check()
            ? $careerListing->applications()->where('user_id', auth()->id())->exists()
            : false;
        $profile = auth()->user()?->candidateProfile;
        $relatedListings = CareerListing::published()
            ->whereKeyNot($careerListing->id)
            ->where('department', $careerListing->department)
            ->limit(2)
            ->get();

        return view('jobs.show', compact('careerListing', 'hasApplied', 'profile', 'relatedListings'));
    }
}
