<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeRecord extends Model
{
    protected $fillable = [
        'user_id',
        'job_title',
        'started_on',
        'contract_end_on',
        'terminated_on',
    ];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'contract_end_on' => 'date',
            'terminated_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }
}
