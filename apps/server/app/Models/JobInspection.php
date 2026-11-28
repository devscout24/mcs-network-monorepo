<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobInspection extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id',
        'inspection_form_id',
        'status',
        'vin',
        'mileage',
        'registration',
        'job_reference',
        'testing_technician_name',
        'eicr',
        'observations',
        'handover_checks',
        'test_readings',
        'safety_dates',
        'tyres',
        'torque',
        'damp_comments',
        'meter_conditions',
        'started_at',
        'submitted_at',
        'pdf_path',
        'last_emailed_at',
        'last_emailed_to',
    ];

    protected function casts(): array
    {
        return [
            'observations' => 'array',
            'handover_checks' => 'array',
            'test_readings' => 'array',
            'safety_dates' => 'array',
            'tyres' => 'array',
            'torque' => 'array',
            'meter_conditions' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'last_emailed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Job, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    /**
     * @return BelongsTo<InspectionForm, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(InspectionForm::class, 'inspection_form_id');
    }

    /**
     * @return HasMany<JobChecklistResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(JobChecklistResponse::class, 'job_inspection_id');
    }

    /**
     * @return HasMany<JobSignature, $this>
     */
    public function signatures(): HasMany
    {
        return $this->hasMany(JobSignature::class, 'job_inspection_id');
    }

    /**
     * @return HasMany<JobDampReading, $this>
     */
    public function dampReadings(): HasMany
    {
        return $this->hasMany(JobDampReading::class, 'job_inspection_id');
    }

    /**
     * @return HasMany<JobDampIcon, $this>
     */
    public function dampIcons(): HasMany
    {
        return $this->hasMany(JobDampIcon::class, 'job_inspection_id');
    }

    public function getVinChassisNumberAttribute(): ?string
    {
        return $this->vin;
    }

    public function setVinChassisNumberAttribute(?string $val): void
    {
        $this->attributes['vin'] = $val;
    }

    public function getRegistrationNumberAttribute(): ?string
    {
        return $this->registration;
    }

    public function setRegistrationNumberAttribute(?string $val): void
    {
        $this->attributes['registration'] = $val;
    }

    public function getVehicleTypeAttribute(): ?string
    {
        return $this->job?->booking?->vehicle->vehicle_type ?? ($this->form?->key === 'caravan' ? 'caravan' : 'motorhome');
    }

    public function getEicrOfferedAttribute(): bool
    {
        return in_array($this->eicr, ['yes', 'true', true], true);
    }

    public function setEicrOfferedAttribute($val): void
    {
        $this->attributes['eicr'] = $val ? 'yes' : 'no';
    }

    public function getDampMeterTypeAttribute(): ?string
    {
        return $this->meter_conditions['meter_model'] ?? null;
    }

    public function setDampMeterTypeAttribute(?string $val): void
    {
        $mc = $this->meter_conditions ?? [];
        $mc['meter_model'] = $val;
        $this->meter_conditions = $mc;
    }

    public function getDampMeterSerialAttribute(): ?string
    {
        return $this->meter_conditions['calibration'] ?? null;
    }

    public function setDampMeterSerialAttribute(?string $val): void
    {
        $mc = $this->meter_conditions ?? [];
        $mc['calibration'] = $val;
        $this->meter_conditions = $mc;
    }

    public function getDampAmbientTempAttribute(): ?string
    {
        return $this->meter_conditions['temperature'] ?? null;
    }

    public function setDampAmbientTempAttribute(?string $val): void
    {
        $mc = $this->meter_conditions ?? [];
        $mc['temperature'] = $val;
        $this->meter_conditions = $mc;
    }

    public function getDampWeatherConditionsAttribute(): ?string
    {
        return $this->meter_conditions['weather'] ?? null;
    }

    public function setDampWeatherConditionsAttribute(?string $val): void
    {
        $mc = $this->meter_conditions ?? [];
        $mc['weather'] = $val;
        $this->meter_conditions = $mc;
    }

    public function getRoadSafetyDataAttribute(): array
    {
        return [
            'wheel_nut_torque_nm' => $this->torque['torque'] ?? null,
            'road_tyres' => $this->tyres ?? [],
        ];
    }

    public function setRoadSafetyDataAttribute(?array $val): void
    {
        if ($val) {
            if (isset($val['wheel_nut_torque_nm'])) {
                $t = $this->torque ?? [];
                $t['torque'] = $val['wheel_nut_torque_nm'];
                $this->torque = $t;
            }
            if (isset($val['road_tyres'])) {
                $this->tyres = $val['road_tyres'];
            }
        }
    }
}
