<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrectionRequest extends Model
{
    protected $fillable = [
        'employee_record_id',
        'employee_document_id',
        'message',
        'status',
        'hrd_response',
        'responded_by_id',
        'responded_at',
    ];

    protected function casts(): array
    {
        return ['responded_at' => 'immutable_datetime'];
    }

    public function employeeRecord(): BelongsTo
    {
        return $this->belongsTo(EmployeeRecord::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocument::class, 'employee_document_id');
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by_id');
    }
}
