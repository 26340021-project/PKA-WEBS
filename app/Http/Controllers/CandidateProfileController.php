<?php

namespace App\Http\Controllers;

use App\Models\CandidateProfile;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class CandidateProfileController extends Controller
{
    private const PROFILE_EDIT_VERIFICATION_TTL = 600;

    public function edit(Request $request): View
    {
        abort_unless($request->user()->role === 'candidate', 403);

        $storedProfile = $request->user()->candidateProfile;
        $profile = $storedProfile ? clone $storedProfile : null;
        $unreadableSensitiveFields = [];
        foreach ($this->encryptedFields() as $field) {
            try {
                $profile?->getAttribute($field);
            } catch (DecryptException) {
                $profile->setAttribute($field, null);
                $unreadableSensitiveFields[] = $field;
            }
        }

        $requiresPrivacyConsent = ! $profile?->privacy_consent_at
            || $profile->privacy_notice_version !== CandidateProfile::PRIVACY_NOTICE_VERSION;
        $storedFiles = [];
        foreach ([
            'photo' => 'photo_path',
            'cv' => 'cv_file_path',
            'ktp_document' => 'ktp_file_path',
            'diploma_document' => 'diploma_file_path',
            'certificate_document' => 'certificate_file_path',
            'other_document' => 'other_file_path',
        ] as $input => $column) {
            $storedFiles[$input] = $this->storedFileExists($profile?->{$column});
        }

        $profileCompletionItems = CandidateProfile::completionItems($profile, $storedFiles['cv']);
        $missingProfileItems = array_values(array_filter(
            $profileCompletionItems,
            fn (array $item) => ! $item['complete'],
        ));
        if ($missingProfileItems === [] && ! $this->hasVerifiedProfileEdit($request)) {
            return view('candidate.profile-show', compact('profile', 'storedFiles'));
        }

        return view('candidate.profile', compact(
            'profile',
            'unreadableSensitiveFields',
            'requiresPrivacyConsent',
            'storedFiles',
        ));
    }

    public function verifyProfileEdit(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'candidate', 403);

        $request->validate([
            'edit_password' => ['required', 'current_password'],
        ], [
            'edit_password.required' => 'Masukkan kata sandi untuk mengedit profil.',
            'edit_password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
        ]);

        abort_unless($this->isProfileComplete($request->user()->candidateProfile), 403);

        $request->session()->put('candidate_profile_edit_verified_at', now()->timestamp);

        return redirect()->route('profile.edit')->with('status', 'Kata sandi terverifikasi. Kamu dapat mengedit profil selama 10 menit.');
    }

    public function acceptPrivacyNotice(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'candidate', 403);

        $data = $request->validate([
            'privacy_consent' => ['accepted'],
            'privacy_notice_version' => ['required', 'in:'.CandidateProfile::PRIVACY_NOTICE_VERSION],
        ]);
        $profile = $user->candidateProfile;
        $hasCurrentConsent = $profile?->privacy_consent_at
            && $profile->privacy_notice_version === CandidateProfile::PRIVACY_NOTICE_VERSION;

        if (! $hasCurrentConsent) {
            $user->candidateProfile()->updateOrCreate([], [
                'privacy_consent_at' => now(),
                'privacy_notice_version' => $data['privacy_notice_version'],
            ]);

            Log::info('Candidate accepted privacy notice', [
                'candidate_user_id' => $user->id,
                'privacy_notice_version' => $data['privacy_notice_version'],
            ]);
        }

        return response()->json([
            'consented' => true,
            'message' => 'Persetujuan privasi berhasil disimpan.',
        ]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'candidate', 403);

        $profile = $user->candidateProfile;
        if ($this->isProfileComplete($profile) && ! $this->hasVerifiedProfileEdit($request)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi verifikasi berakhir. Verifikasi kata sandi kembali sebelum mengedit profil.',
                ], 403);
            }

            return redirect()->route('profile.edit')->withErrors([
                'current_password' => 'Verifikasi kata sandi kembali sebelum mengedit profil.',
            ]);
        }
        $hasCurrentConsent = $profile?->privacy_consent_at
            && $profile->privacy_notice_version === CandidateProfile::PRIVACY_NOTICE_VERSION;
        $removableFiles = [
            'remove_cv' => ['input' => 'cv', 'path' => $profile?->cv_file_path],
            'remove_photo' => ['input' => 'photo', 'path' => $profile?->photo_path],
            'remove_ktp_document' => ['input' => 'ktp_document', 'path' => $profile?->ktp_file_path],
            'remove_diploma_document' => ['input' => 'diploma_document', 'path' => $profile?->diploma_file_path],
            'remove_certificate_document' => ['input' => 'certificate_document', 'path' => $profile?->certificate_file_path],
            'remove_other_document' => ['input' => 'other_document', 'path' => $profile?->other_file_path],
        ];
        $requiresDeleteVerification = collect($removableFiles)->contains(
            fn (array $file, string $removeInput): bool => $request->boolean($removeInput)
                && ! $request->hasFile($file['input'])
                && filled($file['path']),
        );
        $data = $request->validate([
            'current_password' => [
                $requiresDeleteVerification ? 'required' : 'nullable',
                'current_password',
            ],
            'privacy_consent' => [$hasCurrentConsent ? 'sometimes' : 'accepted'],
            'privacy_notice_version' => [
                $hasCurrentConsent ? 'sometimes' : 'required',
                'in:'.CandidateProfile::PRIVACY_NOTICE_VERSION,
            ],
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
            'work_history.*' => ['array:company,department,period'],
            'work_history.*.company' => ['nullable', 'string', 'max:160'],
            'work_history.*.department' => ['nullable', 'string', 'max:120'],
            'work_history.*.period' => ['nullable', 'string', 'max:80'],
            'mother_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'emergency_contact_address' => ['nullable', 'string', 'max:1000'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'photo_position_x' => ['sometimes', 'integer', 'between:0,100'],
            'photo_position_y' => ['sometimes', 'integer', 'between:0,100'],
            'ktp_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'diploma_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'certificate_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'other_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'remove_cv' => ['sometimes', 'boolean'],
            'remove_photo' => ['sometimes', 'boolean'],
            'remove_ktp_document' => ['sometimes', 'boolean'],
            'remove_diploma_document' => ['sometimes', 'boolean'],
            'remove_certificate_document' => ['sometimes', 'boolean'],
            'remove_other_document' => ['sometimes', 'boolean'],
        ], [
            'current_password.required' => 'Masukkan kata sandi untuk menghapus berkas.',
            'current_password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
        ]);
        unset($data['current_password']);

        $unreadableSensitiveFields = [];
        foreach ($this->encryptedFields() as $field) {
            if (! filled($profile?->getRawOriginal($field))) {
                continue;
            }
            try {
                $profile->getAttribute($field);
            } catch (DecryptException) {
                $unreadableSensitiveFields[] = $field;
                if (! filled($data[$field] ?? null)) {
                    unset($data[$field]);
                }
            }
        }
        if ($unreadableSensitiveFields) {
            Log::warning('Candidate profile update preserved unreadable encrypted fields', [
                'candidate_user_id' => $user->id,
                'fields' => $unreadableSensitiveFields,
            ]);
        }

        $previousCv = $profile?->cv_file_path;
        $previousPhoto = $profile?->photo_path;
        $skills = preg_split('/[\r\n,;]+/', $data['skills'] ?? '') ?: [];
        $hasSkills = array_key_exists('skills', $data);
        $hasWorkHistory = array_key_exists('work_history', $data);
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
            $data['privacy_consent'],
            $data['privacy_notice_version'],
            $data['skills'],
            $data['work_history'],
            $data['cv'],
            $data['photo'],
            $data['ktp_document'],
            $data['diploma_document'],
            $data['certificate_document'],
            $data['other_document'],
            $data['remove_cv'],
            $data['remove_photo'],
            $data['remove_ktp_document'],
            $data['remove_diploma_document'],
            $data['remove_certificate_document'],
            $data['remove_other_document'],
        );

        $attributes = $data;
        if (! $hasCurrentConsent) {
            $attributes['privacy_consent_at'] = now();
            $attributes['privacy_notice_version'] = CandidateProfile::PRIVACY_NOTICE_VERSION;
        }
        if ($hasSkills) {
            $attributes['skills'] = $skills;
        }
        if ($hasWorkHistory) {
            $attributes['work_history'] = $workHistory;
        }

        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('candidate-cvs', config('filesystems.private'));
            if (! $cvPath) {
                throw new RuntimeException('CV could not be stored on the private disk.');
            }
            $attributes['cv_file_path'] = $cvPath;
        }

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('candidate-photos', config('filesystems.private'));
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

            $path = $request->file($input)->store('candidate-documents', config('filesystems.private'));
            if (! $path) {
                throw new RuntimeException('Candidate document could not be stored on the private disk.');
            }

            $previousDocumentPaths[] = data_get($profile, $column);
            $attributes[$column] = $path;
        }

        foreach ([
            'remove_cv' => ['input' => 'cv', 'column' => 'cv_file_path'],
            'remove_photo' => ['input' => 'photo', 'column' => 'photo_path'],
            'remove_ktp_document' => ['input' => 'ktp_document', 'column' => 'ktp_file_path'],
            'remove_diploma_document' => ['input' => 'diploma_document', 'column' => 'diploma_file_path'],
            'remove_certificate_document' => ['input' => 'certificate_document', 'column' => 'certificate_file_path'],
            'remove_other_document' => ['input' => 'other_document', 'column' => 'other_file_path'],
        ] as $removeInput => $file) {
            if (! $request->boolean($removeInput) || $request->hasFile($file['input'])) {
                continue;
            }
            if (! in_array($file['column'], ['cv_file_path', 'photo_path'], true)) {
                $previousDocumentPaths[] = data_get($profile, $file['column']);
            }
            $attributes[$file['column']] = null;
        }

        if ($profile && $unreadableSensitiveFields) {
            // Saving would decrypt the stored value to check for changes and fail with
            // "The MAC is invalid" (APP_KEY mismatch). Reload without those columns so
            // unreadable ciphertext is neither touched nor decrypted.
            $columns = array_values(array_diff(
                Schema::getColumnListing($profile->getTable()),
                $unreadableSensitiveFields,
            ));
            $profile = $user->candidateProfile()->select($columns)->first();
            $profile->fill($attributes)->save();
        } else {
            $profile = $user->candidateProfile()->updateOrCreate([], $attributes);
        }
        $user->setRelation('candidateProfile', $profile);

        if ($request->hasFile('photo') && $previousPhoto) {
            Storage::disk(config('filesystems.private'))->delete($previousPhoto);
        }

        if ($request->hasFile('cv') && $previousCv && ! $user->applications()->where('resume_path', $previousCv)->exists()) {
            Storage::disk(config('filesystems.private'))->delete($previousCv);
        }
        if ($request->boolean('remove_cv') && ! $request->hasFile('cv') && $previousCv && ! $user->applications()->where('resume_path', $previousCv)->exists()) {
            Storage::disk(config('filesystems.private'))->delete($previousCv);
        }
        if ($request->boolean('remove_photo') && ! $request->hasFile('photo') && $previousPhoto) {
            Storage::disk(config('filesystems.private'))->delete($previousPhoto);
        }

        foreach (array_filter($previousDocumentPaths) as $previousDocumentPath) {
            Storage::disk(config('filesystems.private'))->delete($previousDocumentPath);
        }

        $request->session()->forget('candidate_profile_edit_verified_at');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profil dan berkas berhasil diperbarui.',
                'redirect' => route('profile.edit'),
            ]);
        }

        return redirect()->route('profile.edit')->with('status', 'Profil dan CV berhasil diperbarui.');
    }

    public function downloadCv(Request $request)
    {
        abort_unless($request->user()->role === 'candidate', 403);

        $path = $request->user()->candidateProfile?->cv_file_path;
        abort_unless($path && Storage::disk(config('filesystems.private'))->exists($path), 404);

        $inline = ! $request->boolean('download');

        return Storage::disk(config('filesystems.private'))->response($path, 'CV-'.$request->user()->id.'.pdf', [
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="CV-'.$request->user()->id.'.pdf"',
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
    }

    public function photo(Request $request)
    {
        abort_unless($request->user()->role === 'candidate', 403);

        $path = $request->user()->candidateProfile?->photo_path;
        abort_unless($path && Storage::disk(config('filesystems.private'))->exists($path), 404);

        return Storage::disk(config('filesystems.private'))->response($path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function encryptedFields(): array
    {
        return [
            'birth_place',
            'birth_date',
            'nik',
            'address',
            'gender',
            'mother_name',
            'emergency_contact_name',
            'emergency_contact_phone',
            'emergency_contact_address',
        ];
    }

    private function storedFileExists(?string $path): bool
    {
        return filled($path) && Storage::disk(config('filesystems.private'))->exists($path);
    }

    private function isProfileComplete(?CandidateProfile $profile): bool
    {
        return array_filter(
            CandidateProfile::completionItems($profile, $this->storedFileExists($profile?->cv_file_path)),
            fn (array $item) => ! $item['complete'],
        ) === [];
    }

    private function hasVerifiedProfileEdit(Request $request): bool
    {
        $verifiedAt = $request->session()->get('candidate_profile_edit_verified_at');
        if (! is_numeric($verifiedAt)
            || $verifiedAt > now()->timestamp
            || now()->timestamp - (int) $verifiedAt > self::PROFILE_EDIT_VERIFICATION_TTL) {
            $request->session()->forget('candidate_profile_edit_verified_at');

            return false;
        }

        return true;
    }
}
