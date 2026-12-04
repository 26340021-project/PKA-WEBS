<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->text('birth_place')->nullable();
            $table->text('birth_date')->nullable();
            $table->text('nik')->nullable();
            $table->text('address')->nullable();
            $table->text('gender')->nullable();
            $table->string('last_education', 120)->nullable();
            $table->string('major', 160)->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->json('work_history')->nullable();
            $table->text('mother_name')->nullable();
            $table->text('emergency_contact_name')->nullable();
            $table->text('emergency_contact_phone')->nullable();
            $table->text('emergency_contact_address')->nullable();
            $table->string('ktp_file_path')->nullable();
            $table->string('diploma_file_path')->nullable();
            $table->string('certificate_file_path')->nullable();
            $table->string('other_file_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('candidate_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'birth_place',
                'birth_date',
                'nik',
                'address',
                'gender',
                'last_education',
                'major',
                'graduation_year',
                'work_history',
                'mother_name',
                'emergency_contact_name',
                'emergency_contact_phone',
                'emergency_contact_address',
                'ktp_file_path',
                'diploma_file_path',
                'certificate_file_path',
                'other_file_path',
            ]);
        });
    }
};
