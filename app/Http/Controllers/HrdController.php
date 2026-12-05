<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationStatusUpdated;
use App\Models\Application;
use App\Models\CareerListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HrdController extends Controller
{
    public function index(): View
    {
        $listings = CareerListing::query()->withCount('applications')->latest()->get();
        $applicationCount = Application::count();
        $statusCounts = Application::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $monthStart = now()->startOfMonth()->subMonths(5);
        $monthlyCounts = Application::query()
            ->where('created_at', '>=', $monthStart)
            ->get(['created_at'])
            ->countBy(fn (Application $application): string => $application->created_at->format('Y-m'));
        $monthlyApplications = collect(range(0, 5))->map(function (int $offset) use ($monthStart, $monthlyCounts): array {
            $month = $monthStart->copy()->addMonths($offset);

            return [
                'label' => $month->translatedFormat('M'),
                'count' => $monthlyCounts->get($month->format('Y-m'), 0),
            ];
        });
        $maxMonthlyApplications = max(1, $monthlyApplications->max('count'));
        $trendPoints = $monthlyApplications->values()->map(
            fn (array $month, int $index): string => (30 + ($index * 112)).','.(154 - (int) round($month['count'] / $maxMonthlyApplications * 120)),
        )->implode(' ');

        return view('hrd.overview', [
            'listings' => $listings->take(5),
            'listingCount' => $listings->count(),
            'applicationCount' => $applicationCount,
            'activeListingCount' => CareerListing::published()->count(),
            'pendingCount' => $statusCounts->only(['submitted', 'under_review', 'in_process'])->sum(),
            'acceptedCount' => $statusCounts->get('accepted', 0),
            'statusCounts' => $statusCounts,
            'monthlyApplications' => $monthlyApplications,
            'trendPoints' => $trendPoints,
        ]);
    }

    public function listings(): View
    {
        $listings = CareerListing::query()->withCount('applications')->latest()->get();

        return view('hrd.listings', compact('listings'));
    }

    public function applications(): View
    {
        $applications = Application::query()
            ->with(['user.candidateProfile', 'careerListing'])
            ->latest()
            ->paginate(12);

        return view('hrd.applications', compact('applications'));
    }

    public function storeListing(Request $request): RedirectResponse
    {
        CareerListing::create($this->listingAttributes($request));

        return redirect()->route('hrd.listings.index')->with('status', 'Lowongan berhasil dibuat.');
    }

    public function updateListing(Request $request, CareerListing $careerListing): RedirectResponse
    {
        $careerListing->update($this->listingAttributes($request, $careerListing));

        return redirect()->route('hrd.listings.index')->with('status', 'Lowongan berhasil diperbarui.');
    }

    public function destroyListing(CareerListing $careerListing): RedirectResponse
    {
        $careerListing->delete();

        return redirect()->route('hrd.listings.index')->with('status', 'Lowongan dan lamaran terkait berhasil dihapus.');
    }

    public function updateApplication(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['submitted', 'under_review', 'in_process', 'shortlisted', 'accepted', 'rejected'])],
        ]);
        $previousStatus = $application->status;
        $application->update($data);

        if ($previousStatus !== $application->status) {
            $statusLabels = [
                'submitted' => 'Terkirim',
                'under_review' => 'Sedang ditinjau',
                'in_process' => 'Sedang diproses',
                'shortlisted' => 'Tahap berikutnya',
                'accepted' => 'Diterima',
                'rejected' => 'Belum sesuai',
            ];
            $application->user->careerHistoryEvents()->create([
                'application_id' => $application->id,
                'actor_user_id' => $request->user()->id,
                'event_type' => 'application_status',
                'title' => 'Status lamaran diperbarui',
                'description' => ($statusLabels[$previousStatus] ?? $previousStatus).' → '.($statusLabels[$application->status] ?? $application->status),
                'occurred_at' => now(),
            ]);
            $application->load(['user', 'careerListing']);
            Mail::to($application->user->email)->send(new ApplicationStatusUpdated($application));
        }

        return redirect()->route('hrd.applications.index')->with('status', 'Status lamaran berhasil diperbarui.');
    }

    public function destroyApplication(Application $application): RedirectResponse
    {
        $application->delete();

        return redirect()->route('hrd.applications.index')->with('status', 'Lamaran berhasil dihapus.');
    }

    public function sendMessage(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $application->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('hrd.chat.index', $application)->with('status', 'Pesan berhasil dikirim kepada kandidat.');
    }

    public function downloadResume(Application $application)
    {
        abort_unless($application->user->candidateProfile?->privacy_consent_at, 403);
        abort_unless(Storage::disk(config('filesystems.private'))->exists($application->resume_path), 404);
        Log::info('HRD accessed candidate application CV', [
            'actor_user_id' => auth()->id(),
            'candidate_user_id' => $application->user_id,
            'application_id' => $application->id,
        ]);

        $inline = ! request()->boolean('download');

        return Storage::disk(config('filesystems.private'))->response(
            $application->resume_path,
            'CV-kandidat-'.$application->user_id.'.pdf',
            [
                'Cache-Control' => 'private, no-store',
                'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="CV-kandidat-'.$application->user_id.'.pdf"',
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            ],
        );
    }

    private function listingAttributes(Request $request, ?CareerListing $careerListing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'department' => ['required', 'string', 'max:100'],
            'location' => ['required', 'string', 'max:160'],
            'employment_type' => ['required', 'string', 'max:60'],
            'workplace_mode' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:8000'],
            'image_path' => ['nullable', Rule::in(array_keys(CareerListing::POSTER_IMAGES))],
            'requirements_text' => ['nullable', 'string', 'max:5000'],
            'responsibilities_text' => ['nullable', 'string', 'max:5000'],
            'matching_skills_text' => ['nullable', 'string', 'max:3000'],
            'deadline' => ['nullable', 'date'],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'gte:salary_min'],
            'status' => ['required', Rule::in(['draft', 'published', 'closed'])],
        ]);

        $slug = Str::slug($data['title']);
        $duplicateSlug = CareerListing::query()
            ->where('slug', $slug)
            ->when($careerListing, fn ($query) => $query->whereKeyNot($careerListing->id))
            ->exists();

        if ($duplicateSlug) {
            throw ValidationException::withMessages([
                'title' => 'Judul tersebut sudah digunakan untuk lowongan lain.',
            ]);
        }

        return [
            'slug' => $slug,
            'title' => $data['title'],
            'department' => $data['department'],
            'location' => $data['location'],
            'employment_type' => $data['employment_type'],
            'workplace_mode' => $data['workplace_mode'],
            'description' => $data['description'],
            'image_path' => array_key_exists('image_path', $data) ? $data['image_path'] : $careerListing?->image_path,
            'requirements' => $this->linesToArray($data['requirements_text'] ?? ''),
            'responsibilities' => $this->linesToArray($data['responsibilities_text'] ?? ''),
            'matching_skills' => $this->linesToArray($data['matching_skills_text'] ?? ''),
            'deadline' => $data['deadline'] ?? null,
            'salary_min' => $data['salary_min'] ?? null,
            'salary_max' => $data['salary_max'] ?? null,
            'status' => $data['status'],
            'is_featured' => $request->boolean('is_featured'),
            'is_sample' => $request->boolean('is_sample'),
        ];
    }

    private function linesToArray(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', $value) ?: [])));
    }
}
