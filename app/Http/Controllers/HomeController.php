<?php

namespace App\Http\Controllers;

use App\Models\CareerListing;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'string', 'max:40'],
        ]);

        $listings = CareerListing::query()
            ->published()
            ->when($filters['q'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['department'] ?? null, fn ($query, string $department) => $query->where('department', $department))
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('employment_type', $type))
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate(6)
            ->withQueryString();

        $departments = CareerListing::published()->distinct()->orderBy('department')->pluck('department');
        $sampleListings = CareerListing::published()->where('is_sample', true)->exists();

        return view('jobs.index', compact('listings', 'departments', 'sampleListings', 'filters'));
    }
}
