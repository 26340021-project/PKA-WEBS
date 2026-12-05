<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectionRequest;
use App\Models\CandidateProfile;
use App\Models\EmployeeDocument;
use App\Models\EmployeeRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class HrdEmployeeController extends Controller
{
    public function index(): View
    {
        $employees = User::query()
            ->where('role', 'employee')
            ->with(['employeeRecord.correctionRequests' => fn ($query) => $query->where('status', 'pending')])
            ->latest()
            ->paginate(15);

        return view('hrd.employees.index', compact('employees'));
    }

    public function show(User $employee): View
    {
        abort_unless($employee->role === 'employee', 404);
        $employee->load([
            'employeeRecord.documents' => fn ($query) => $query->latest(),
            'employeeRecord.correctionRequests.document',
        ]);
        $record = $employee->employeeRecord;
        abort_unless($record, 404);

        return view('hrd.employees.show', compact('employee', 'record'));
    }

    public function promote(Request $request, User $candidate): RedirectResponse
    {
        abort_unless($candidate->role === 'candidate', 404);
        $profile = $candidate->candidateProfile;
        abort_unless(
            $profile?->privacy_consent_at
                && $profile->privacy_notice_version === CandidateProfile::PRIVACY_NOTICE_VERSION,
            403,
            'Kandidat harus menyetujui pemberitahuan privasi terbaru terlebih dahulu.',
        );

        $data = $request->validate([
            'job_title' => ['required', 'string', 'max:160'],
            'started_on' => ['required', 'date'],
            'contract_end_on' => ['nullable', 'date', 'after_or_equal:started_on'],
            'contract_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:20480'],
        ]);

        $storedPath = null;
        if ($request->hasFile('contract_file')) {
            $storedPath = $request->file('contract_file')->store('employee-documents/'.$candidate->id, config('filesystems.private'));
            if (! $storedPath) {
                throw new RuntimeException('Employment contract could not be stored on the private disk.');
            }
        }

        try {
            DB::transaction(function () use ($candidate, $data, $request, $storedPath) {
                $candidate->refresh();
                abort_unless($candidate->role === 'candidate', 409, 'Status akun kandidat sudah berubah.');
                $record = EmployeeRecord::create([
                    'user_id' => $candidate->id,
                    'job_title' => $data['job_title'],
                    'started_on' => $data['started_on'],
                    'contract_end_on' => $data['contract_end_on'] ?? null,
                ]);
                $candidate->forceFill(['role' => 'employee'])->save();

                if ($storedPath) {
                    $file = $request->file('contract_file');
                    $record->documents()->create([
                        'uploaded_by_id' => $request->user()->id,
                        'category' => 'contract',
                        'title' => 'Kontrak kerja awal',
                        'file_path' => $storedPath,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk(config('filesystems.private'))->delete($storedPath);
            }
            throw $exception;
        }

        Log::info('HRD promoted candidate to employee', [
            'actor_user_id' => $request->user()->id,
            'employee_user_id' => $candidate->id,
        ]);

        return redirect()->route('hrd.employees.show', $candidate)->with('status', 'Kandidat berhasil dialihkan menjadi karyawan.');
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        $data = $request->validate([
            'job_title' => ['required', 'string', 'max:160'],
            'started_on' => ['required', 'date'],
            'contract_end_on' => ['nullable', 'date', 'after_or_equal:started_on'],
        ]);
        $employee->employeeRecord->update($data);

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Informasi jabatan dan kontrak berhasil diperbarui.');
    }

    public function storeDocument(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        $data = $request->validate([
            'category' => ['required', Rule::in(['attendance', 'contract', 'other'])],
            'title' => ['required', 'string', 'max:160'],
            'period_start' => ['nullable', 'required_if:category,attendance', 'date'],
            'period_end' => ['nullable', 'required_if:category,attendance', 'date', 'after_or_equal:period_start'],
            'file' => ['required', 'file', 'mimes:pdf,xls,xlsx,csv,doc,docx', 'max:20480'],
        ]);

        $file = $request->file('file');
        $path = $file->store('employee-documents/'.$employee->id, config('filesystems.private'));
        if (! $path) {
            throw new RuntimeException('Employee document could not be stored on the private disk.');
        }

        try {
            $employee->employeeRecord->documents()->create([
                'uploaded_by_id' => $request->user()->id,
                'category' => $data['category'],
                'title' => $data['title'],
                'period_start' => $data['period_start'] ?? null,
                'period_end' => $data['period_end'] ?? null,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            ]);
        } catch (Throwable $exception) {
            Storage::disk(config('filesystems.private'))->delete($path);
            throw $exception;
        }

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Berkas karyawan berhasil disimpan.');
    }

    public function respondToCorrection(Request $request, User $employee, AttendanceCorrectionRequest $correction): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        abort_unless($correction->employee_record_id === $employee->employeeRecord->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'rejected'])],
            'hrd_response' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $correction->update([
            ...$data,
            'responded_by_id' => $request->user()->id,
            'responded_at' => now(),
        ]);

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Tanggapan koreksi absensi berhasil disimpan.');
    }

    public function document(User $employee, EmployeeDocument $document)
    {
        abort_unless($employee->role === 'employee' && $document->employee_record_id === $employee->employeeRecord?->id, 404);
        $disk = Storage::disk(config('filesystems.private'));
        abort_unless($disk->exists($document->file_path), 404);

        Log::info('HRD accessed employee document', [
            'actor_user_id' => auth()->id(),
            'employee_user_id' => $employee->id,
            'document_id' => $document->id,
        ]);

        $inline = in_array($document->mime_type, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true);
        $filename = str_replace(['"', "\r", "\n"], '_', basename($document->original_name));

        return $disk->response($document->file_path, null, [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
    }
}
