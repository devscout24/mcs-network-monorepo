<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairAppointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'repair_quote_id',
        'scheduled_date',
        'time_slot',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(RepairQuote::class, 'repair_quote_id');
    }
}

