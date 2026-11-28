<?php

namespace Tests\Unit\Services;

use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class BookingExpiryLogicTest extends TestCase
{
    /**
     * Determines whether a draft booking has exceeded the abandonment threshold.
     */
    protected function isBookingExpired(Carbon $createdAt, Carbon $now, int $thresholdMinutes = 30): bool
    {
        return $createdAt->diffInMinutes($now) >= $thresholdMinutes;
    }

    /**
     * Determines whether a Stripe authorization hold is approaching the 7-day void threshold (> 6 days old).
     */
    protected function isAuthorizationExpiringSoon(Carbon $authorizedAt, Carbon $now, int $thresholdDays = 6): bool
    {
        return $authorizedAt->diffInDays($now) >= $thresholdDays;
    }

    public function test_draft_booking_older_than_30_minutes_is_flagged_for_expiry(): void
    {
        $now = Carbon::parse('2026-10-23 12:00:00');
        $created35MinutesAgo = Carbon::parse('2026-10-23 11:25:00');

        $this->assertTrue($this->isBookingExpired($created35MinutesAgo, $now, 30));
    }

    public function test_fresh_draft_booking_within_30_minutes_is_not_expired(): void
    {
        $now = Carbon::parse('2026-10-23 12:00:00');
        $created10MinutesAgo = Carbon::parse('2026-10-23 11:50:00');

        $this->assertFalse($this->isBookingExpired($created10MinutesAgo, $now, 30));
    }

    public function test_exact_30_minute_boundary_is_expired(): void
    {
        $now = Carbon::parse('2026-10-23 12:00:00');
        $createdExact30Ago = Carbon::parse('2026-10-23 11:30:00');

        $this->assertTrue($this->isBookingExpired($createdExact30Ago, $now, 30));
    }

    public function test_stripe_hold_over_6_days_old_triggers_urgency_alert(): void
    {
        $now = Carbon::parse('2026-10-23 12:00:00');
        $authorized6DaysAgo = Carbon::parse('2026-10-17 10:00:00');

        $this->assertTrue($this->isAuthorizationExpiringSoon($authorized6DaysAgo, $now, 6));
    }

    public function test_stripe_hold_under_6_days_old_is_not_flagged(): void
    {
        $now = Carbon::parse('2026-10-23 12:00:00');
        $authorized2DaysAgo = Carbon::parse('2026-10-21 12:00:00');

        $this->assertFalse($this->isAuthorizationExpiringSoon($authorized2DaysAgo, $now, 6));
    }
}
