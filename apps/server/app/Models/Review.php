<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'engineer_id',
        'token',
        'overall_rating',
        'punctuality_rating',
        'quality_rating',
        'communication_rating',
        'comment',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_rating' => 'integer',
            'punctuality_rating' => 'integer',
            'quality_rating' => 'integer',
            'communication_rating' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Job, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * @return BelongsTo<Engineer, $this>
     */
    public function engineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class);
    }
}
