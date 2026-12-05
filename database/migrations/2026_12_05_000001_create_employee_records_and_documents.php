<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('photo_position_x')->default(50);
            $table->unsignedTinyInteger('photo_position_y')->default(50);
        });

        Schema::create('employee_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('job_title', 160);
            $table->date('started_on');
            $table->date('contract_end_on')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 24);
            $table->string('title', 160);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('file_path');
            $table->string('original_name', 255);
            $table->string('mime_type', 127);
            $table->timestamps();
            $table->index(['employee_record_id', 'category']);
        });

        Schema::create('attendance_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_document_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->string('status', 24)->default('pending');
            $table->text('hrd_response')->nullable();
            $table->foreignId('responded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_correction_requests');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_records');

        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->dropColumn(['photo_position_x', 'photo_position_y']);
        });
    }
};
