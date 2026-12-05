<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CareerHistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless(in_array($request->user()->role, ['candidate', 'employee'], true), Response::HTTP_FORBIDDEN);

        $events = $request->user()
            ->careerHistoryEvents()
            ->with('application.careerListing')
            ->orderByDesc('occurred_at')
            ->get()
            ->groupBy(fn ($event) => $event->occurred_at->format('Y-m'));

        return view('candidate.history', compact('events'));
    }
}
