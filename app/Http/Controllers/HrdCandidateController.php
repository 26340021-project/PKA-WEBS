<?php

namespace App\Http\Controllers;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

class HrdCandidateController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $candidates = User::query()
            ->where('role', 'candidate')
            ->with('candidateProfile')
            ->withCount('applications')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhereHas('candidateProfile', fn ($profile) => $profile
                            ->whereNotNull('privacy_consent_at')
                            ->where('phone', 'like', '%'.$search.'%'));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('hrd.accounts.index', [
            'candidates' => $candidates,
            'search' => $search,
            'candidateCount' => User::where('role', 'candidate')->count(),
            'activeCount' => User::where('role', 'candidate')->where('is_active', true)->count(),
            'inactiveCount' => User::where('role', 'candidate')->where('is_active', false)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
        ]);

        $candidate = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $candidate->forceFill(['role' => 'candidate', 'is_active' => true])->save();

        return redirect()->route('hrd.accounts.show', $candidate)
            ->with('status', 'Akun kandidat berhasil dibuat.');
    }

    public function show(User $candidate): View
    {
        $this->ensureCandidate($candidate);
        $candidate->load(['candidateProfile', 'applications.careerListing']);

        $unreadableSensitiveFields = [];
        $storedProfile = $candidate->candidateProfile;
        $profile = $storedProfile ? clone $storedProfile : null;
        $hasPrivacyConsent = (bool) $profile?->privacy_consent_at;
        $sensitiveFields = [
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
        $profileFields = [
            ...$sensitiveFields,
            'phone',
            'location',
            'headline',
            'summary',
            'skills',
            'experience',
            'education',
            'last_education',
            'major',
            'graduation_year',
            'work_history',
            'photo_path',
            'cv_file_path',
            'ktp_file_path',
            'diploma_file_path',
            'certificate_file_path',
            'other_file_path',
        ];

        if (! $hasPrivacyConsent) {
            foreach ($profileFields as $field) {
                $profile?->setAttribute($field, null);
            }
        } else {
            foreach ($sensitiveFields as $field) {
                try {
                    $profile?->getAttribute($field);
                } catch (DecryptException) {
                    $profile->setAttribute($field, null);
                    $unreadableSensitiveFields[] = $field;
                }
            }

            Log::info('HRD accessed candidate private profile', [
                'actor_user_id' => auth()->id(),
                'candidate_user_id' => $candidate->id,
            ]);
        }

        return view('hrd.accounts.show', compact(
            'candidate',
            'profile',
            'unreadableSensitiveFields',
            'hasPrivacyConsent',
        ));
    }

    public function update(Request $request, User $candidate): RedirectResponse
    {
        $this->ensureCandidate($candidate);
        $candidate->loadMissing('candidateProfile');
        $profileInputs = [
            ...array_keys($this->profileRules()),
            ...array_keys($this->privateProfileRules()),
            'remove_photo',
            'remove_cv',
            'remove_ktp_document',
            'remove_diploma_document',
            'remove_certificate_document',
            'remove_other_document',
        ];
        if (! $candidate->candidateProfile?->privacy_consent_at && $request->hasAny($profileInputs)) {
            abort(403, 'Kandidat belum memberikan persetujuan untuk pemrosesan data profil.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($candidate->id)],
            'password' => ['nullable', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
            ...$this->profileRules(),
            ...$this->privateProfileRules(),
            'remove_photo' => ['sometimes', 'boolean'],
            'remove_cv' => ['sometimes', 'boolean'],
            'remove_ktp_document' => ['sometimes', 'boolean'],
            'remove_diploma_document' => ['sometimes', 'boolean'],
            'remove_certificate_document' => ['sometimes', 'boolean'],
            'remove_other_document' => ['sometimes', 'boolean'],
        ]);

        $profile = $candidate->candidateProfile;
        $previousPaths = [
            'photo' => $profile?->photo_path,
            'cv' => $profile?->cv_file_path,
            'ktp_document' => $profile?->ktp_file_path,
            'diploma_document' => $profile?->diploma_file_path,
            'certificate_document' => $profile?->certificate_file_path,
            'other_document' => $profile?->other_file_path,
        ];
        $uploads = [
            'photo' => 'photo_path',
            'cv' => 'cv_file_path',
            'ktp_document' => 'ktp_file_path',
            'diploma_document' => 'diploma_file_path',
            'certificate_document' => 'certificate_file_path',
            'other_document' => 'other_file_path',
        ];
        $removeInputs = [
            'photo' => 'remove_photo',
            'cv' => 'remove_cv',
            'ktp_document' => 'remove_ktp_document',
            'diploma_document' => 'remove_diploma_document',
            'certificate_document' => 'remove_certificate_document',
            'other_document' => 'remove_other_document',
        ];
        $newPaths = [];
        foreach ($uploads as $input => $column) {
            if ($request->hasFile($input)) {
                $path = $request->file($input)->store(
                    $input === 'photo' ? 'candidate-photos' : ($input === 'cv' ? 'candidate-cvs' : 'candidate-documents'),
                    config('filesystems.private'),
                );
                if (! $path) {
                    throw new RuntimeException('Candidate file could not be stored on the private disk.');
                }
                $newPaths[$column] = $path;
            } elseif ($request->boolean($removeInputs[$input])) {
                $newPaths[$column] = null;
            }
        }

        $candidate->name = $data['name'];
        $candidate->email = $data['email'];
        if (filled($data['password'] ?? null)) {
            $candidate->password = $data['password'];
        }
        $candidate->save();

        if ($candidate->candidateProfile?->privacy_consent_at) {
            $profileAttributes = $this->profileAttributes($data);
            foreach ($this->unreadableSensitiveFields($candidate->candidateProfile, $data) as $field) {
                unset($profileAttributes[$field]);
            }
            $profileAttributes = [...$profileAttributes, ...$newPaths];
            $candidate->candidateProfile()->updateOrCreate([], $profileAttributes);

            foreach ($uploads as $input => $column) {
                $previousPath = $previousPaths[$input];
                if (! $previousPath || (! isset($newPaths[$column]) && ! $request->boolean($removeInputs[$input]))) {
                    continue;
                }
                if ($input === 'cv' && $candidate->applications()->where('resume_path', $previousPath)->exists()) {
                    continue;
                }
                Storage::disk(config('filesystems.private'))->delete($previousPath);
            }
        }

        Log::info('HRD updated candidate private profile', [
            'actor_user_id' => auth()->id(),
            'candidate_user_id' => $candidate->id,
            'file_changes' => array_keys($newPaths),
        ]);

        return redirect()->route('hrd.accounts.show', $candidate)
            ->with('status', 'Data kandidat berhasil diperbarui.');
    }

    public function updateStatus(Request $request, User $candidate): RedirectResponse
    {
        $this->ensureCandidate($candidate);
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $candidate->forceFill(['is_active' => (bool) $data['is_active']])->save();

        $message = $candidate->is_active
            ? 'Akun kandidat berhasil diaktifkan.'
            : 'Akun kandidat dinonaktifkan. Riwayat lamaran dan CV tetap tersimpan.';

        return redirect()->route('hrd.accounts.show', $candidate)->with('status', $message);
    }

    public function photo(User $candidate)
    {
        $this->ensureCandidate($candidate);
        $this->ensureCandidateConsent($candidate);
        $path = $candidate->candidateProfile?->photo_path;
        abort_unless($path && Storage::disk(config('filesystems.private'))->exists($path), 404);
        $this->logPrivateFileAccess($candidate, 'photo');

        return Storage::disk(config('filesystems.private'))->response($path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cv(User $candidate)
    {
        $this->ensureCandidate($candidate);
        $this->ensureCandidateConsent($candidate);
        $path = $candidate->candidateProfile?->cv_file_path;
        abort_unless($path && Storage::disk(config('filesystems.private'))->exists($path), 404);
        $this->logPrivateFileAccess($candidate, 'cv');

        $inline = ! request()->boolean('download');

        return Storage::disk(config('filesystems.private'))->response($path, 'CV-kandidat-'.$candidate->id.'.pdf', [
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="CV-kandidat-'.$candidate->id.'.pdf"',
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
    }

    public function document(User $candidate, string $document)
    {
        $this->ensureCandidate($candidate);
        $this->ensureCandidateConsent($candidate);

        $documents = [
            'ktp' => ['column' => 'ktp_file_path', 'name' => 'KTP'],
            'diploma' => ['column' => 'diploma_file_path', 'name' => 'Ijazah'],
            'certificate' => ['column' => 'certificate_file_path', 'name' => 'Sertifikat'],
            'other' => ['column' => 'other_file_path', 'name' => 'Berkas-tambahan'],
        ];
        abort_unless(isset($documents[$document]), 404);

        $path = data_get($candidate->candidateProfile, $documents[$document]['column']);
        abort_unless($path && Storage::disk(config('filesystems.private'))->exists($path), 404);
        $this->logPrivateFileAccess($candidate, $document);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        $disk = Storage::disk(config('filesystems.private'));
        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        $inline = ! request()->boolean('download') && in_array($mimeType, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true);
        $filename = $documents[$document]['name'].'-'.$candidate->id.'.'.$extension;

        return $disk->response($path, $filename, [
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
    }

    private function profileRules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:32'],
            'location' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'skills' => ['nullable', 'string', 'max:1500'],
            'experience' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'photo_position_x' => ['sometimes', 'integer', 'between:0,100'],
            'photo_position_y' => ['sometimes', 'integer', 'between:0,100'],
        ];
    }

    private function privateProfileRules(): array
    {
        return [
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
            'ktp_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'diploma_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'certificate_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'other_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    private function profileAttributes(array $data): array
    {
        $skills = preg_split('/[\r\n,;]+/', $data['skills'] ?? '') ?: [];
        $workHistory = array_map(
            fn (array $entry) => array_map(static fn ($value) => is_string($value) ? trim($value) : $value, $entry),
            $data['work_history'] ?? [],
        );
        $workHistory = array_values(array_filter(
            $workHistory,
            fn (array $entry) => count(array_filter($entry, fn ($value) => filled($value))) > 0,
        ));

        $attributes = [
            'phone' => $data['phone'] ?? null,
            'location' => $data['location'] ?? null,
            'headline' => $data['headline'] ?? null,
            'summary' => $data['summary'] ?? null,
            'skills' => array_values(array_unique(array_filter(array_map('trim', $skills)))),
            'experience' => $data['experience'] ?? null,
            'education' => $data['education'] ?? null,
            'photo_position_x' => $data['photo_position_x'] ?? null,
            'photo_position_y' => $data['photo_position_y'] ?? null,
            'birth_place' => $data['birth_place'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
            'nik' => $data['nik'] ?? null,
            'address' => $data['address'] ?? null,
            'gender' => $data['gender'] ?? null,
            'last_education' => $data['last_education'] ?? null,
            'major' => $data['major'] ?? null,
            'graduation_year' => $data['graduation_year'] ?? null,
            'work_history' => $workHistory,
            'mother_name' => $data['mother_name'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            'emergency_contact_address' => $data['emergency_contact_address'] ?? null,
        ];

        return array_filter(
            $attributes,
            fn ($value, $field): bool => array_key_exists($field, $data),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    private function ensureCandidateConsent(User $candidate): void
    {
        abort_unless($candidate->candidateProfile?->privacy_consent_at, 403);
    }

    private function unreadableSensitiveFields(CandidateProfile $profile, array $data): array
    {
        $unreadableFields = [];
        foreach ([
            'birth_place',
            'birth_date',
            'nik',
            'address',
            'gender',
            'mother_name',
            'emergency_contact_name',
            'emergency_contact_phone',
            'emergency_contact_address',
        ] as $field) {
            if (! filled($profile->getRawOriginal($field))) {
                continue;
            }
            try {
                $profile->getAttribute($field);
            } catch (DecryptException) {
                if (! filled($data[$field] ?? null)) {
                    $unreadableFields[] = $field;
                }
            }
        }

        if ($unreadableFields) {
            Log::warning('HRD candidate update preserved unreadable encrypted fields', [
                'actor_user_id' => auth()->id(),
                'candidate_user_id' => $profile->user_id,
                'fields' => $unreadableFields,
            ]);
        }

        return $unreadableFields;
    }

    private function logPrivateFileAccess(User $candidate, string $fileType): void
    {
        Log::info('HRD accessed candidate private file', [
            'actor_user_id' => auth()->id(),
            'candidate_user_id' => $candidate->id,
            'file_type' => $fileType,
        ]);
    }

    private function ensureCandidate(User $candidate): void
    {
        abort_unless($candidate->role === 'candidate', 404);
    }
}
