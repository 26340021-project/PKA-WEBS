<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('career_listing_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('match_score');
            $table->json('matched_skills');
            $table->json('missing_skills');
            $table->unsignedTinyInteger('required_count');
            $table->string('method', 80);
            $table->timestamps();
            $table->unique(['user_id', 'career_listing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_recommendations');
    }
};
