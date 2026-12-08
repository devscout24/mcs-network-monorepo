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
        'covered_postcodes',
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
            'covered_postcodes' => 'array',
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
     * Normalize a comma/newline/space-separated list (or array) of UK postcode areas/districts/full postcodes.
     *
     * @return list<string>
     */
    public static function parsePostcodeList(mixed $input): array
    {
        if (is_null($input)) {
            return [];
        }

        $rawItems = is_array($input)
            ? $input
            : (preg_split('/[\r\n,;]+/', (string) $input) ?: []);

        $normalized = [];
        foreach ($rawItems as $item) {
            $trimmed = strtoupper(trim((string) $item));
            if ($trimmed === '') {
                continue;
            }
            // If someone pasted space-separated prefixes like "G ML PA KA" (no full inward code), split on spaces
            if (preg_match('/^[A-Z]{1,2}\d{0,2}[A-Z]?(\s+[A-Z]{1,2}\d{0,2}[A-Z]?)+$/', $trimmed)
                && !preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\s+\d[A-Z]{2}$/', $trimmed)) {
                $parts = preg_split('/\s+/', $trimmed) ?: [];
            } else {
                $parts = [$trimmed];
            }

            foreach ($parts as $part) {
                $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', $part) ?? '');
                if ($clean !== '' && preg_match('/^[A-Z]{1,2}[0-9A-Z]{0,6}$/', $clean)) {
                    $normalized[$clean] = $clean;
                }
            }
        }

        return array_values($normalized);
    }

    /**
     * Check whether this engineer has an explicit list of covered postcodes configured.
     */
    public function hasExplicitPostcodeList(): bool
    {
        return !empty($this->covered_postcodes) && is_array($this->covered_postcodes);
    }

    /**
     * Check whether a customer UK postcode matches this engineer's explicit covered_postcodes list.
     * Handles area codes (e.g. "G", "ML", "EH"), outward districts (e.g. "G4", "G40", "EH1"),
     * and full postcodes (e.g. "G40 2AA") without false prefix collisions (e.g. "G" never matches "GU1").
     */
    public function coversPostcodeExplicitly(string $postcode): bool
    {
        if (!$this->hasExplicitPostcodeList()) {
            return false;
        }

        $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', $postcode) ?? '');
        if ($clean === '') {
            return false;
        }

        // Split UK postcode into outward code (e.g. G40, GU1, EH1) and area letters (e.g. G, GU, EH)
        $outward = preg_match('/^([A-Z]{1,2}\d[A-Z\d]?)\d[A-Z]{2}$/', $clean, $m) ? $m[1] : $clean;
        $area = preg_match('/^([A-Z]{1,2})/', $outward, $am) ? $am[1] : '';

        foreach ($this->covered_postcodes as $rule) {
            $ruleClean = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $rule) ?? '');
            if ($ruleClean === '') {
                continue;
            }

            // 1. Letters-only UK postcode area (e.g. "G", "ML", "EH", "PA")
            if (ctype_alpha($ruleClean)) {
                if ($area === $ruleClean) {
                    return true;
                }
                continue;
            }

            // 2. Full postcode rule (ends with inward digit + 2 letters)
            if (preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/', $ruleClean)) {
                if ($clean === $ruleClean) {
                    return true;
                }
                continue;
            }

            // 3. Outward district rule (e.g. "G4", "G40", "EH1", "KY11", "EC1A")
            if ($outward === $ruleClean) {
                return true;
            }
        }

        return false;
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
