<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('career_listing_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('submitted')->index();
            $table->text('cover_letter');
            $table->string('resume_path');
            $table->unsignedTinyInteger('match_score')->nullable();
            $table->json('matched_skills')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'career_listing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
