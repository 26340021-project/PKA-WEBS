<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobRecommendation extends Model
{
    protected $fillable = [
        'user_id',
        'career_listing_id',
        'match_score',
        'matched_skills',
        'missing_skills',
        'required_count',
        'method',
    ];

    protected function casts(): array
    {
        return [
            'matched_skills' => 'array',
            'missing_skills' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function careerListing(): BelongsTo
    {
        return $this->belongsTo(CareerListing::class);
    }
}
