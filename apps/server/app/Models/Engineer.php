<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Engineer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'slug',
        'bio',
        'service_area',
        'service_radius_miles',
        'postcode',
        'latitude',
        'longitude',
        'qualifications',
        'insurance_expiry',
        'is_available',
        'acceptance_rate',
        'on_time_rate',
        'average_rating',
        'jobs_completed',
    ];

    protected function casts(): array
    {
        return [
            'qualifications' => 'array',
            'insurance_expiry' => 'date',
            'is_available' => 'boolean',
            'acceptance_rate' => 'decimal:2',
            'on_time_rate' => 'decimal:2',
            'average_rating' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<EngineerSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(EngineerSchedule::class);
    }

    /**
     * @return HasMany<EngineerScheduleOverride, $this>
     */
    public function scheduleOverrides(): HasMany
    {
        return $this->hasMany(EngineerScheduleOverride::class);
    }

    /**
     * @return HasMany<Job, $this>
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /**
     * @return HasMany<Earning, $this>
     */
    public function earnings(): HasMany
    {
        return $this->hasMany(Earning::class);
    }

    /**
     * @return HasMany<PaymentMethod, $this>
     */
    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentMethod::class);
    }

    /**
     * @return HasMany<PayoutRequest, $this>
     */
    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getStatusAttribute(): string
    {
        return ($this->user && $this->user->is_active) ? 'active' : 'suspended';
    }

    public function getBalanceAttribute(): float
    {
        $totalEarned = (float) $this->earnings()->where('status', 'available')->sum('net_amount');
        $totalPaid = (float) $this->payoutRequests()->where('status', 'approved')->sum('amount');
        return max(0, round($totalEarned - $totalPaid, 2));
    }

    /**
     * Recalculate dynamic acceptance rate, completed jobs count, and average rating.
     */
    public function syncPerformanceMetrics(): void
    {
        $accepted = Job::where('engineer_id', $this->id)
            ->whereIn('status', ['accepted', 'in_progress', 'completed'])
            ->count();

        $declined = Job::where('declined_by_engineer_id', $this->id)->count();

        $totalOffered = $accepted + $declined;
        $acceptanceRate = $totalOffered > 0 ? round(($accepted / $totalOffered) * 100, 2) : 0.00;

        $jobsCompleted = Job::where('engineer_id', $this->id)
            ->where('status', 'completed')
            ->count();

        $avgReview = $this->reviews()->whereNotNull('overall_rating')->avg('overall_rating');
        $rating = $avgReview ? round((float) $avgReview, 2) : 0.00;

        // On-time rate based on punctuality reviews or completion
        $punctualReviews = $this->reviews()->whereNotNull('punctuality_rating');
        $totalPunctual = $punctualReviews->count();
        if ($totalPunctual > 0) {
            $onTimeCount = $this->reviews()->where('punctuality_rating', '>=', 4)->count();
            $onTimeRate = round(($onTimeCount / $totalPunctual) * 100, 2);
        } elseif ($jobsCompleted > 0) {
            $onTimeRate = 100.00;
        } else {
            $onTimeRate = 0.00;
        }

        $this->update([
            'acceptance_rate' => $acceptanceRate,
            'jobs_completed' => $jobsCompleted,
            'average_rating' => $rating,
            'on_time_rate' => $onTimeRate,
        ]);
    }
}
