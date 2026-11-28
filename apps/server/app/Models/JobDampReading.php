<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobDampReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_inspection_id',
        'view',
        'x',
        'y',
        'value',
        'band',
    ];

    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'value' => 'integer',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(JobInspection::class, 'job_inspection_id');
    }

    public function getVehicleViewAttribute(): string
    {
        return $this->view;
    }

    public function getXPercentAttribute(): float
    {
        return (float) ($this->x * 100);
    }

    public function getYPercentAttribute(): float
    {
        return (float) ($this->y * 100);
    }
}
