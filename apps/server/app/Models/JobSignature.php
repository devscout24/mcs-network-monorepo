<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobSignature extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_inspection_id',
        'role',
        'signature_path',
        'signed_by_name',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(JobInspection::class, 'job_inspection_id');
    }

    public function getSignatureDataAttribute(): ?string
    {
        if (!$this->signature_path) {
            return null;
        }
        if (str_starts_with($this->signature_path, 'data:image')) {
            return $this->signature_path;
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($this->signature_path)) {
            $raw = \Illuminate\Support\Facades\Storage::disk('public')->get($this->signature_path);
            $mime = \Illuminate\Support\Facades\Storage::disk('public')->mimeType($this->signature_path) ?: 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode($raw);
        }
        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->signature_path);
    }

    public function getSigneeNameAttribute(): ?string
    {
        return $this->signed_by_name;
    }
}
