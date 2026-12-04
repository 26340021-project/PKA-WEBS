<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class CandidateProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->candidateProfile;

        return view('candidate.profile', compact('profile'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
            'location' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'skills' => ['nullable', 'string', 'max:1500'],
            'experience' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:3000'],
            'birth_place' => ['nullable', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'nik' => ['nullable', 'digits:16'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gender' => ['nullable', 'in:male,female,undisclosed'],
            'last_education' => ['nullable', 'string', 'max:120'],
            'major' => ['nullable', 'string', 'max:160'],
            'graduation_year' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
            'work_history' => ['nullable', 'array', 'max:3'],
            'work_history.*.company' => ['nullable', 'string', 'max:160'],
            'work_history.*.department' => ['nullable', 'string', 'max:120'],
            'work_history.*.period' => ['nullable', 'string', 'max:80'],
            'mother_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'emergency_contact_address' => ['nullable', 'string', 'max:1000'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'ktp_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'diploma_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'certificate_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'other_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $profile = $user->candidateProfile;
        $previousCv = $profile?->cv_file_path;
        $previousPhoto = $profile?->photo_path;
        $skills = preg_split('/[\r\n,;]+/', $data['skills'] ?? '') ?: [];
        $skills = array_values(array_unique(array_filter(array_map('trim', $skills))));
        $workHistory = array_map(
            fn (array $entry) => array_map(static fn ($value) => is_string($value) ? trim($value) : $value, $entry),
            $data['work_history'] ?? [],
        );
        $workHistory = array_values(array_filter(
            $workHistory,
            fn (array $entry) => count(array_filter($entry, fn ($value) => filled($value))) > 0,
        ));
        unset(
            $data['skills'],
            $data['work_history'],
            $data['cv'],
            $data['photo'],
            $data['ktp_document'],
            $data['diploma_document'],
            $data['certificate_document'],
            $data['other_document'],
        );

        $attributes = [
            ...$data,
            'skills' => $skills,
            'work_history' => $workHistory,
        ];

        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('candidate-cvs', 'local');
            if (! $cvPath) {
                throw new RuntimeException('CV could not be stored on the private disk.');
            }
            $attributes['cv_file_path'] = $cvPath;
        }

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('candidate-photos', 'local');
            if (! $photoPath) {
                throw new RuntimeException('Candidate photo could not be stored on the private disk.');
            }
            $attributes['photo_path'] = $photoPath;
        }

        $previousDocumentPaths = [];
        foreach ([
            'ktp_document' => 'ktp_file_path',
            'diploma_document' => 'diploma_file_path',
            'certificate_document' => 'certificate_file_path',
            'other_document' => 'other_file_path',
        ] as $input => $column) {
            if (! $request->hasFile($input)) {
                continue;
            }

            $path = $request->file($input)->store('candidate-documents', 'local');
            if (! $path) {
                throw new RuntimeException('Candidate document could not be stored on the private disk.');
            }

            $previousDocumentPaths[] = data_get($profile, $column);
            $attributes[$column] = $path;
        }

        $profile = $user->candidateProfile()->updateOrCreate([], $attributes);
        $user->setRelation('candidateProfile', $profile);

        if ($request->hasFile('photo') && $previousPhoto) {
            Storage::disk('local')->delete($previousPhoto);
        }

        if ($request->hasFile('cv') && $previousCv && ! $user->applications()->where('resume_path', $previousCv)->exists()) {
            Storage::disk('local')->delete($previousCv);
        }

        foreach (array_filter($previousDocumentPaths) as $previousDocumentPath) {
            Storage::disk('local')->delete($previousDocumentPath);
        }

        return redirect()->route('profile.edit')->with('status', 'Profil dan CV berhasil diperbarui.');
    }

    public function downloadCv(Request $request)
    {
        $path = $request->user()->candidateProfile?->cv_file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'CV-'.$request->user()->id.'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function photo(Request $request)
    {
        $path = $request->user()->candidateProfile?->photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
