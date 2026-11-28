<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class InspectionForm extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'footer_text',
        'technician_notice',
        'finalisation_disclaimer',
        'fire_safety_disclaimer',
        'damp_please_note',
        'red_banner',
        'has_mileage',
        'has_registration',
        'has_tyres_torque',
    ];

    protected function casts(): array
    {
        return [
            'has_mileage' => 'boolean',
            'has_registration' => 'boolean',
            'has_tyres_torque' => 'boolean',
        ];
    }

    /**
     * @return HasMany<InspectionSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(InspectionSection::class)->orderBy('sort_order');
    }

    /**
     * @return HasManyThrough<InspectionItem, InspectionSection, $this>
     */
    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(InspectionItem::class, InspectionSection::class);
    }

    /**
     * @return HasMany<JobInspection, $this>
     */
    public function jobInspections(): HasMany
    {
        return $this->hasMany(JobInspection::class);
    }
}
