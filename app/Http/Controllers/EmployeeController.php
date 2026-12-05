<?php

namespace App\Http\Controllers;

use App\Models\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function show(Request $request): View
    {
        $record = $request->user()->employeeRecord()
            ->with([
                'documents' => fn ($query) => $query->where('category', 'attendance')->latest(),
                'correctionRequests.document',
            ])
            ->firstOrFail();

        return view('employee.dashboard', compact('record'));
    }

    public function contracts(Request $request): View
    {
        $record = $request->user()->employeeRecord()
            ->with(['documents' => fn ($query) => $query->where('category', 'contract')->latest()])
            ->firstOrFail();

        return view('employee.contracts', compact('record'));
    }

    public function insurance(Request $request): View
    {
        $record = $request->user()->employeeRecord()
            ->with(['documents' => fn ($query) => $query->whereIn('category', ['bpjs', 'bpjs_tk'])->latest()])
            ->firstOrFail();

        return view('employee.insurance', compact('record'));
    }

    public function requestCorrection(Request $request, EmployeeDocument $document): RedirectResponse
    {
        $record = $request->user()->employeeRecord()->firstOrFail();
        abort_unless($document->employee_record_id === $record->id && $document->category === 'attendance', 404);

        $data = $request->validate([
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $record->correctionRequests()->create([
            'employee_document_id' => $document->id,
            'message' => $data['message'],
        ]);

        return redirect()->route('employee.dashboard')->with('status', 'Permintaan koreksi absensi berhasil dikirim ke HRD.');
    }

    public function document(Request $request, EmployeeDocument $document)
    {
        $record = $request->user()->employeeRecord()->firstOrFail();
        abort_unless($document->employee_record_id === $record->id, 404);

        return $this->respondWithPrivateFile($request, $document);
    }

    private function respondWithPrivateFile(Request $request, EmployeeDocument $document)
    {
        $disk = Storage::disk(config('filesystems.private'));
        abort_unless($disk->exists($document->file_path), 404);
        $inline = ! $request->boolean('download') && in_array($document->mime_type, [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ], true);
        $filename = str_replace(['"', "\r", "\n"], '_', basename($document->original_name));
        $headers = [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ];

        return $disk->response($document->file_path, null, $headers);
    }
}
