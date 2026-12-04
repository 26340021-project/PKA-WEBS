<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                        ->orWhereHas('candidateProfile', fn ($profile) => $profile->where('phone', 'like', '%'.$search.'%'));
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
            ...$this->profileRules(),
        ]);

        $photoPath = $this->storePhoto($request);
        $candidate = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $candidate->forceFill(['role' => 'candidate', 'is_active' => true])->save();
        $candidate->candidateProfile()->create([
            ...$this->profileAttributes($data),
            'photo_path' => $photoPath,
        ]);

        return redirect()->route('hrd.accounts.show', $candidate)
            ->with('status', 'Akun kandidat berhasil dibuat.');
    }

    public function show(User $candidate): View
    {
        $this->ensureCandidate($candidate);
        $candidate->load(['candidateProfile', 'applications.careerListing']);

        $unreadableSensitiveFields = [];
        $profile = $candidate->candidateProfile;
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
            try {
                $profile?->getAttribute($field);
            } catch (DecryptException) {
                $profile->setAttribute($field, null);
                $unreadableSensitiveFields[] = $field;
            }
        }

        return view('hrd.accounts.show', compact('candidate', 'unreadableSensitiveFields'));
    }

    public function update(Request $request, User $candidate): RedirectResponse
    {
        $this->ensureCandidate($candidate);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($candidate->id)],
            'password' => ['nullable', Password::min(12)->letters()->mixedCase()->numbers()->symbols(), 'confirmed'],
            ...$this->profileRules(),
        ]);

        $previousPhoto = $candidate->candidateProfile?->photo_path;
        $photoPath = $this->storePhoto($request);
        $candidate->name = $data['name'];
        $candidate->email = $data['email'];
        if (filled($data['password'] ?? null)) {
            $candidate->password = $data['password'];
        }
        $candidate->save();

        $profileAttributes = $this->profileAttributes($data);
        if ($photoPath) {
            $profileAttributes['photo_path'] = $photoPath;
        }
        $candidate->candidateProfile()->updateOrCreate([], $profileAttributes);

        if ($photoPath && $previousPhoto) {
            Storage::disk('local')->delete($previousPhoto);
        }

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
        $path = $candidate->candidateProfile?->photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function cv(User $candidate)
    {
        $this->ensureCandidate($candidate);
        $path = $candidate->candidateProfile?->cv_file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'CV-kandidat-'.$candidate->id.'.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function document(User $candidate, string $document)
    {
        $this->ensureCandidate($candidate);

        $documents = [
            'ktp' => ['column' => 'ktp_file_path', 'name' => 'KTP'],
            'diploma' => ['column' => 'diploma_file_path', 'name' => 'Ijazah'],
            'certificate' => ['column' => 'certificate_file_path', 'name' => 'Sertifikat'],
            'other' => ['column' => 'other_file_path', 'name' => 'Berkas-tambahan'],
        ];
        abort_unless(isset($documents[$document]), 404);

        $path = data_get($candidate->candidateProfile, $documents[$document]['column']);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $path,
            $documents[$document]['name'].'-'.$candidate->id.'.'.$extension,
            [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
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
        ];
    }

    private function profileAttributes(array $data): array
    {
        $skills = preg_split('/[\r\n,;]+/', $data['skills'] ?? '') ?: [];

        return [
            'phone' => $data['phone'] ?? null,
            'location' => $data['location'] ?? null,
            'headline' => $data['headline'] ?? null,
            'summary' => $data['summary'] ?? null,
            'skills' => array_values(array_unique(array_filter(array_map('trim', $skills)))),
            'experience' => $data['experience'] ?? null,
            'education' => $data['education'] ?? null,
        ];
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $path = $request->file('photo')->store('candidate-photos', 'local');
        if (! $path) {
            throw new RuntimeException('Candidate photo could not be stored on the private disk.');
        }

        return $path;
    }

    private function ensureCandidate(User $candidate): void
    {
        abort_unless($candidate->role === 'candidate', 404);
    }
}
