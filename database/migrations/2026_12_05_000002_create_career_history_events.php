<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_records', function (Blueprint $table) {
            $table->date('terminated_on')->nullable()->after('contract_end_on');
        });

        Schema::create('career_history_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['user_id', 'occurred_at']);
        });

        $now = now();
        foreach (DB::table('users')->whereIn('role', ['candidate', 'employee'])->get(['id', 'created_at']) as $user) {
            DB::table('career_history_events')->insert([
                'user_id' => $user->id,
                'event_type' => 'account_created',
                'title' => 'Akun kandidat dibuat',
                'description' => 'Perjalanan karier dimulai.',
                'occurred_at' => $user->created_at ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (DB::table('applications')->get(['id', 'user_id', 'status', 'created_at', 'updated_at']) as $application) {
            DB::table('career_history_events')->insert([
                'user_id' => $application->user_id,
                'application_id' => $application->id,
                'event_type' => 'application_submitted',
                'title' => 'Lamaran dikirim',
                'description' => 'Lamaran berhasil diterima oleh sistem.',
                'occurred_at' => $application->created_at ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($application->status !== 'submitted') {
                DB::table('career_history_events')->insert([
                    'user_id' => $application->user_id,
                    'application_id' => $application->id,
                    'event_type' => 'application_status',
                    'title' => 'Status lamaran: '.str_replace('_', ' ', ucfirst($application->status)),
                    'description' => 'Status terakhir sebelum riwayat proses otomatis diaktifkan.',
                    'occurred_at' => $application->updated_at ?? $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (DB::table('employee_records')->get(['id', 'user_id', 'job_title', 'started_on', 'contract_end_on']) as $record) {
            DB::table('career_history_events')->insert([
                'user_id' => $record->user_id,
                'event_type' => 'employee_started',
                'title' => 'Mulai bekerja sebagai karyawan',
                'description' => 'Jabatan: '.$record->job_title.'.',
                'occurred_at' => $record->started_on,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($record->contract_end_on) {
                DB::table('career_history_events')->insert([
                    'user_id' => $record->user_id,
                    'event_type' => 'contract_end_recorded',
                    'title' => 'Tanggal akhir kontrak tercatat',
                    'description' => 'Tanggal akhir kontrak: '.Carbon::parse($record->contract_end_on)->translatedFormat('d M Y').'.',
                    'occurred_at' => $record->contract_end_on,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach (DB::table('employee_documents')
            ->join('employee_records', 'employee_records.id', '=', 'employee_documents.employee_record_id')
            ->where('employee_documents.category', 'contract')
            ->get([
                'employee_records.user_id',
                'employee_documents.uploaded_by_id',
                'employee_documents.created_at',
            ]) as $document) {
            DB::table('career_history_events')->insert([
                'user_id' => $document->user_id,
                'actor_user_id' => $document->uploaded_by_id,
                'event_type' => 'employee_contract_document',
                'title' => 'Dokumen kontrak dibagikan',
                'description' => 'Dokumen kontrak kerja dibagikan melalui portal karyawan.',
                'occurred_at' => $document->created_at ?? $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('career_history_events');

        Schema::table('employee_records', function (Blueprint $table) {
            $table->dropColumn('terminated_on');
        });
    }
};
