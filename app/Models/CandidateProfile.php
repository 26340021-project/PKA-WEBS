<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'phone',
        'location',
        'headline',
        'summary',
        'skills',
        'experience',
        'education',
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
        'cv_file_path',
        'photo_path',
        'ktp_file_path',
        'diploma_file_path',
        'certificate_file_path',
        'other_file_path',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'birth_place' => 'encrypted',
            'birth_date' => 'encrypted',
            'nik' => 'encrypted',
            'address' => 'encrypted',
            'gender' => 'encrypted',
            'work_history' => 'array',
            'mother_name' => 'encrypted',
            'emergency_contact_name' => 'encrypted',
            'emergency_contact_phone' => 'encrypted',
            'emergency_contact_address' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
