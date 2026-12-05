<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class EmployeeProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->candidateProfile;
        $isEditing = $this->hasVerifiedEdit($request);
        $photoPath = $profile?->photo_path;
        $hasPhoto = $photoPath && Storage::disk(config('filesystems.private'))->exists($photoPath);

        return view('employee.profile', compact('profile', 'isEditing', 'hasPhoto'));
    }

    public function verifyEdit(Request $request): RedirectResponse
    {
        $request->validate([
            'edit_password' => ['required', 'current_password'],
        ], [
            'edit_password.required' => 'Masukkan kata sandi untuk mengedit profil.',
            'edit_password.current_password' => 'Kata sandi yang dimasukkan tidak sesuai.',
        ]);

        $request->session()->put('employee_profile_edit_verified_at', now()->timestamp);

        return redirect()->route('employee.profile')->with('status', 'Kata sandi terverifikasi. Anda dapat mengedit profil selama 10 menit.');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->hasVerifiedEdit($request), 403, 'Verifikasi kata sandi diperlukan untuk mengubah profil.');

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
            'location' => ['nullable', 'string', 'max:120'],
            'headline' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'experience' => ['nullable', 'string', 'max:5000'],
            'education' => ['nullable', 'string', 'max:3000'],
            'birth_place' => ['nullable', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'nik' => ['nullable', 'digits:16'],
            'address' => ['nullable', 'string', 'max:1000'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'undisclosed'])],
            'last_education' => ['nullable', 'string', 'max:120'],
            'major' => ['nullable', 'string', 'max:160'],
            'graduation_year' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_photo' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $profile = $user->candidateProfile;
        $oldPhotoPath = $profile?->photo_path;
        unset($data['photo'], $data['remove_photo']);
        $newPhotoPath = null;
        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')->store('employee-profile-photos/'.$user->id, config('filesystems.private'));
            if (! $newPhotoPath) {
                throw new RuntimeException('Employee profile photo could not be stored on the private disk.');
            }
        }

        try {
            $user->candidateProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    ...$data,
                    'photo_path' => $newPhotoPath
                        ?: ($request->boolean('remove_photo') ? null : $oldPhotoPath),
                    'photo_position_x' => 50,
                    'photo_position_y' => 50,
                ],
            );
        } catch (Throwable $exception) {
            if ($newPhotoPath) {
                Storage::disk(config('filesystems.private'))->delete($newPhotoPath);
            }
            throw $exception;
        }

        if (($newPhotoPath || $request->boolean('remove_photo')) && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            $disk = Storage::disk(config('filesystems.private'));
            if ($disk->exists($oldPhotoPath) && ! $disk->delete($oldPhotoPath)) {
                Log::error('Failed to remove replaced employee profile photo.', [
                    'employee_user_id' => $user->id,
                    'file_path' => $oldPhotoPath,
                ]);
            }
        }

        $request->session()->forget('employee_profile_edit_verified_at');

        return redirect()->route('employee.profile')->with('status', 'Detail profil berhasil diperbarui.');
    }

    public function photo(Request $request)
    {
        $path = $request->user()->candidateProfile?->photo_path;
        $disk = Storage::disk(config('filesystems.private'));
        abort_unless($path && $disk->exists($path), 404);

        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, null, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
    }

    private function hasVerifiedEdit(Request $request): bool
    {
        $verifiedAt = $request->session()->get('employee_profile_edit_verified_at');

        return is_int($verifiedAt) && now()->timestamp - $verifiedAt <= 600;
    }
}
