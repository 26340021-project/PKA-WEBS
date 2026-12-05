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
                $candidate->careerHistoryEvents()->create([
                    'actor_user_id' => $request->user()->id,
                    'event_type' => 'employee_started',
                    'title' => 'Mulai bekerja sebagai karyawan',
                    'description' => 'Jabatan: '.$data['job_title'].'.',
                    'occurred_at' => $data['started_on'].' 00:00:00',
                ]);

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
        $previousContractEnd = $employee->employeeRecord->contract_end_on?->toDateString();
        $employee->employeeRecord->update($data);
        $newContractEnd = $employee->employeeRecord->fresh()->contract_end_on?->toDateString();
        if ($previousContractEnd !== $newContractEnd) {
            $isRenewal = $newContractEnd !== null
                && ($previousContractEnd === null || $newContractEnd > $previousContractEnd);
            $employee->careerHistoryEvents()->create([
                'actor_user_id' => $request->user()->id,
                'event_type' => $isRenewal ? 'contract_renewed' : 'contract_updated',
                'title' => $isRenewal ? 'Masa kontrak diperpanjang' : 'Informasi kontrak diperbarui',
                'description' => 'Tanggal akhir kontrak: '.($previousContractEnd ?: 'belum ditentukan').' → '.($newContractEnd ?: 'belum ditentukan').'.',
                'occurred_at' => now(),
            ]);
        }

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Informasi jabatan dan kontrak berhasil diperbarui.');
    }

    public function endContract(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        abort_if($employee->employeeRecord->terminated_on, 409, 'Tanggal berakhirnya hubungan kerja sudah tercatat.');

        $data = $request->validate([
            'terminated_on' => ['required', 'date', 'after_or_equal:'.$employee->employeeRecord->started_on->toDateString()],
            'confirm_termination' => ['accepted'],
        ], [
            'confirm_termination.accepted' => 'Konfirmasi pencatatan berakhirnya hubungan kerja.',
        ]);

        DB::transaction(function () use ($employee, $request, $data): void {
            $record = $employee->employeeRecord()->lockForUpdate()->firstOrFail();
            abort_if($record->terminated_on, 409, 'Tanggal berakhirnya hubungan kerja sudah tercatat.');
            $record->update(['terminated_on' => $data['terminated_on']]);
            $employee->careerHistoryEvents()->create([
                'actor_user_id' => $request->user()->id,
                'event_type' => 'employment_ended',
                'title' => 'Hubungan kerja berakhir',
                'description' => 'Akses ke menu Absensi & Kontrak akan berakhir pada tanggal ini. Riwayat karier tetap dapat dibuka.',
                'occurred_at' => $data['terminated_on'].' 00:00:00',
            ]);
        });

        return redirect()->route('hrd.employees.show', $employee)
            ->with('status', 'Tanggal berakhirnya hubungan kerja dicatat. Akses karyawan akan ditutup pada tanggal tersebut.');
    }

    public function storeDocument(Request $request, User $employee): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        $data = $request->validate([
            'category' => ['required', Rule::in(['attendance', 'contract', 'bpjs', 'bpjs_tk', 'other'])],
            'title' => ['required', 'string', 'max:160'],
            'period_start' => ['nullable', 'required_if:category,attendance', 'date'],
            'period_end' => ['nullable', 'required_if:category,attendance', 'date', 'after_or_equal:period_start'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,xls,xlsx,csv,doc,docx', 'max:20480'],
        ]);

        $file = $request->file('file');
        $path = $file->store('employee-documents/'.$employee->id, config('filesystems.private'));
        if (! $path) {
            throw new RuntimeException('Employee document could not be stored on the private disk.');
        }

        try {
            DB::transaction(function () use ($employee, $request, $data, $file, $path): void {
                $document = $employee->employeeRecord->documents()->create([
                    'uploaded_by_id' => $request->user()->id,
                    'category' => $data['category'],
                    'title' => $data['title'],
                    'period_start' => $data['period_start'] ?? null,
                    'period_end' => $data['period_end'] ?? null,
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                ]);
                $employee->careerHistoryEvents()->create([
                    'actor_user_id' => $request->user()->id,
                    'event_type' => 'employee_document_uploaded',
                    'title' => $this->documentEventTitle($document->category, 'diunggah'),
                    'description' => 'Berkas privat karyawan diperbarui oleh HRD.',
                    'occurred_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            $this->removePrivateFile($path, ['employee_user_id' => $employee->id]);
            throw $exception;
        }

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Berkas karyawan berhasil disimpan.');
    }

    public function updateDocument(Request $request, User $employee, EmployeeDocument $document): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        abort_unless($document->employee_record_id === $employee->employeeRecord->id, 404);

        $data = $request->validate([
            'category' => ['required', Rule::in(['attendance', 'contract', 'bpjs', 'bpjs_tk', 'other'])],
            'title' => ['required', 'string', 'max:160'],
            'period_start' => ['nullable', 'required_if:category,attendance', 'date'],
            'period_end' => ['nullable', 'required_if:category,attendance', 'date', 'after_or_equal:period_start'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,xls,xlsx,csv,doc,docx', 'max:20480'],
        ]);

        $newPath = null;
        if ($request->hasFile('file')) {
            $newPath = $request->file('file')->store('employee-documents/'.$employee->id, config('filesystems.private'));
            if (! $newPath) {
                throw new RuntimeException('Employee document could not be stored on the private disk.');
            }
        }

        $oldPath = $document->file_path;
        try {
            $file = $request->file('file');
            DB::transaction(function () use ($employee, $request, $data, $document, $file, $newPath): void {
                $document->update([
                    'category' => $data['category'],
                    'title' => $data['title'],
                    'period_start' => $data['period_start'] ?? null,
                    'period_end' => $data['period_end'] ?? null,
                    ...($file ? [
                        'file_path' => $newPath,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    ] : []),
                ]);
                $employee->careerHistoryEvents()->create([
                    'actor_user_id' => $request->user()->id,
                    'event_type' => 'employee_document_updated',
                    'title' => $this->documentEventTitle($document->category, 'diperbarui'),
                    'description' => 'Informasi berkas privat karyawan diperbarui oleh HRD.',
                    'occurred_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                $this->removePrivateFile($newPath, ['employee_user_id' => $employee->id]);
            }
            throw $exception;
        }

        if ($newPath && $newPath !== $oldPath) {
            $this->removePrivateFile($oldPath, [
                'employee_user_id' => $employee->id,
                'document_id' => $document->id,
            ]);
        }

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Berkas karyawan berhasil diperbarui.');
    }

    public function destroyDocument(Request $request, User $employee, EmployeeDocument $document): RedirectResponse
    {
        abort_unless($employee->role === 'employee' && $employee->employeeRecord, 404);
        abort_unless($document->employee_record_id === $employee->employeeRecord->id, 404);
        abort_if(
            $document->correctionRequests()->exists(),
            409,
            'Berkas absensi tidak dapat dihapus karena memiliki riwayat permintaan koreksi.',
        );

        DB::transaction(function () use ($document, $employee, $request): void {
            $employee->careerHistoryEvents()->create([
                'actor_user_id' => $request->user()->id,
                'event_type' => 'employee_document_deleted',
                'title' => $this->documentEventTitle($document->category, 'dihapus'),
                'description' => 'Berkas privat karyawan dihapus oleh HRD.',
                'occurred_at' => now(),
            ]);
            $document->delete();
        });

        $this->removePrivateFile($document->file_path, [
            'employee_user_id' => $employee->id,
            'document_id' => $document->id,
        ]);

        Log::info('HRD deleted employee document', [
            'actor_user_id' => $request->user()->id,
            'employee_user_id' => $employee->id,
            'document_id' => $document->id,
            'category' => $document->category,
        ]);

        return redirect()->route('hrd.employees.show', $employee)->with('status', 'Berkas karyawan berhasil dihapus.');
    }

    private function documentEventTitle(string $category, string $action): string
    {
        $categoryLabels = [
            'attendance' => 'Arsip absensi',
            'contract' => 'Dokumen kontrak',
            'bpjs' => 'Arsip BPJS Kesehatan',
            'bpjs_tk' => 'Arsip BPJS Ketenagakerjaan',
            'other' => 'Dokumen karyawan',
        ];

        return ($categoryLabels[$category] ?? 'Dokumen karyawan').' '.$action.' HRD';
    }

    private function removePrivateFile(string $path, array $context): void
    {
        $disk = Storage::disk(config('filesystems.private'));
        if ($disk->exists($path) && ! $disk->delete($path)) {
            Log::error('Failed to remove a private employee document file.', [
                ...$context,
                'file_path' => $path,
            ]);
        }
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
