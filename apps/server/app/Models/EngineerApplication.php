<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngineerApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'postcode',
        'experience_years',
        'qualifications',
        'cover_note',
        'status',
        'admin_notes',
        'reviewed_at',
    ];

    protected $casts = [
        'qualifications' => 'array',
        'reviewed_at' => 'datetime',
        'experience_years' => 'integer',
    ];
}
