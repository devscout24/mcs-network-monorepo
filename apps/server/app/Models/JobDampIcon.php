<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobDampIcon extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_inspection_id',
        'view',
        'type',
        'x',
        'y',
        'rotation',
        'scale',
    ];

    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'rotation' => 'integer',
            'scale' => 'float',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(JobInspection::class, 'job_inspection_id');
    }
}
