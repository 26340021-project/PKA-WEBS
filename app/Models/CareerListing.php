<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareerListing extends Model
{
    use HasFactory;

    public const POSTER_IMAGES = [
        'images/jobs/farmasi-positions.jpeg' => 'Farmasi - Produksi, mutu, maintenance, granulasi, kemas',
        'images/jobs/administrasi-finance.jpeg' => 'Administrasi & Finance',
        'images/jobs/operator-mebel.jpeg' => 'Operator mebel - Sprayman & Sample Maker Finishing',
    ];

    protected $fillable = [
        'slug',
        'title',
        'department',
        'location',
        'employment_type',
        'workplace_mode',
        'salary_min',
        'salary_max',
        'description',
        'image_path',
        'requirements',
        'responsibilities',
        'matching_skills',
        'deadline',
        'status',
        'is_featured',
        'is_sample',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'responsibilities' => 'array',
            'matching_skills' => 'array',
            'deadline' => 'date',
            'is_featured' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $query) {
                $query->whereNull('deadline')->orWhereDate('deadline', '>=', today());
            });
    }
}
