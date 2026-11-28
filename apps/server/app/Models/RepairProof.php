<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairProof extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'repair_quote_id',
        'video_url',
        'photos',
        'customer_confirmed',
        'engineer_notes',
        'admin_notes',
        'signed_off_at',
        'signed_off_by',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'customer_confirmed' => 'boolean',
            'signed_off_at' => 'datetime',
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

    public function signedOffBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_off_by');
    }
}

