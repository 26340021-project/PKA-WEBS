<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateProfile extends Model
{
    use HasFactory;

    public const PRIVACY_NOTICE_VERSION = '2026-12-04-v1';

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
        'photo_position_x',
        'photo_position_y',
        'ktp_file_path',
        'diploma_file_path',
        'certificate_file_path',
        'other_file_path',
        'privacy_consent_at',
        'privacy_notice_version',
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
            'privacy_consent_at' => 'immutable_datetime',
            'mother_name' => 'encrypted',
            'emergency_contact_name' => 'encrypted',
            'emergency_contact_phone' => 'encrypted',
            'emergency_contact_address' => 'encrypted',
        ];
    }

    public static function completionItems(?self $profile, bool $hasStoredCv): array
    {
        return [
            ['label' => 'Nomor telepon', 'complete' => filled($profile?->phone)],
            ['label' => 'Domisili', 'complete' => filled($profile?->location)],
            ['label' => 'Headline profesional', 'complete' => filled($profile?->headline)],
            ['label' => 'Ringkasan diri', 'complete' => filled($profile?->summary)],
            ['label' => 'Pendidikan terakhir', 'complete' => filled($profile?->last_education)],
            ['label' => 'Keahlian', 'complete' => ! empty($profile?->skills)],
            ['label' => 'Pengalaman kerja', 'complete' => filled($profile?->experience)],
            ['label' => 'CV', 'complete' => $hasStoredCv],
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
