<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Job extends Model
{
    use HasFactory;

    protected $table = 'service_jobs';

    protected $fillable = [
        'booking_id',
        'engineer_id',
        'declined_by_engineer_id',
        'status',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'is_referral',
        'is_flyer_booking',
        'referred_engineer_id',
        'referred_unavailable_reason',
        'auto_reassigned_at',
        'accepted_at',
        'started_at',
        'completed_at',
        'engineer_notes',
        'decline_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_referral' => 'boolean',
            'is_flyer_booking' => 'boolean',
            'auto_reassigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<Engineer, $this>
     */
    public function engineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class);
    }

    /**
     * @return BelongsTo<Engineer, $this>
     */
    public function declinedByEngineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class, 'declined_by_engineer_id');
    }

    /**
     * @return BelongsTo<Engineer, $this>
     */
    public function referredEngineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class, 'referred_engineer_id');
    }

    /**
     * @return HasMany<JobChecklistResponse, $this>
     */
    public function checklistResponses(): HasMany
    {
        return $this->hasMany(JobChecklistResponse::class);
    }

    /**
     * @return HasMany<JobPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(JobPhoto::class);
    }

    /**
     * @return HasOne<Earning, $this>
     */
    public function earning(): HasOne
    {
        return $this->hasOne(Earning::class);
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * @return HasOne<JobInspection, $this>
     */
    public function inspection(): HasOne
    {
        return $this->hasOne(JobInspection::class, 'job_id');
    }

    /**
     * @return HasMany<RepairQuote, $this>
     */
    public function repairQuotes(): HasMany
    {
        return $this->hasMany(RepairQuote::class, 'job_id')->orderBy('version');
    }

    /**
     * @return HasOne<RepairQuote, $this>
     */
    public function latestRepairQuote(): HasOne
    {
        return $this->hasOne(RepairQuote::class, 'job_id')->latestOfMany('version');
    }

    /**
     * @return HasOne<RepairAppointment, $this>
     */
    public function repairAppointment(): HasOne
    {
        return $this->hasOne(RepairAppointment::class, 'job_id');
    }

    /**
     * @return HasOne<RepairProof, $this>
     */
    public function repairProof(): HasOne
    {
        return $this->hasOne(RepairProof::class, 'job_id');
    }

    /**
     * Jobs whose requested (QR / direct link) engineer was unavailable when the booking was paid.
     *
     * @param  Builder<Job>  $query
     * @return Builder<Job>
     */
    public function scopeRequestedEngineerUnavailable(Builder $query): Builder
    {
        return $query->whereNotNull('referred_unavailable_reason');
    }

    public function requestedEngineerWasUnavailable(): bool
    {
        return ! empty($this->referred_unavailable_reason);
    }

    public function isRepair(): bool
    {
        if ($this->repairQuotes()->exists()) {
            return true;
        }

        $booking = $this->booking;
        if ($booking && $booking->items()->whereHas('service', fn ($q) => $q->where('slug', 'repairs'))->exists()) {
            return true;
        }

        return false;
    }
}
