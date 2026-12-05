<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->candidateProfile;

        return view('employee.profile', compact('profile'));
    }

    public function update(Request $request): RedirectResponse
    {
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
        ]);

        $request->user()->candidateProfile()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $data,
        );

        return redirect()->route('employee.profile')->with('status', 'Detail profil berhasil diperbarui.');
    }
}
