<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobChecklistResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'job_inspection_id',
        'inspection_item_id',
        'section',
        'item_name',
        'status',
        'notes',
        'photo_path',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(JobInspection::class, 'job_inspection_id');
    }

    public function inspectionItem(): BelongsTo
    {
        return $this->belongsTo(InspectionItem::class, 'inspection_item_id');
    }
}
