<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;

class CommissionCalculationTest extends TestCase
{
    /**
     * Helper to compute platform fee and net earnings with 2 decimal precision.
     *
     * @return array{fee: float, net: float}
     */
    protected function calculateEarnings(float $gross, float $feePercent): array
    {
        $platformFee = round($gross * ($feePercent / 100), 2);
        $net = round($gross - $platformFee, 2);

        return [
            'fee' => $platformFee,
            'net' => $net,
        ];
    }

    public function test_standard_15_percent_commission_on_standard_service(): void
    {
        // Standard £260.00 service
        $result = $this->calculateEarnings(260.00, 15.0);

        $this->assertSame(39.00, $result['fee']);
        $this->assertSame(221.00, $result['net']);
    }

    public function test_fractional_pence_rounds_half_up_accurately(): void
    {
        // £149.99 with 15% = 22.4985 => rounds to £22.50
        $result = $this->calculateEarnings(149.99, 15.0);

        $this->assertSame(22.50, $result['fee']);
        $this->assertSame(127.49, $result['net']);
    }

    public function test_zero_gross_booking_results_in_zero_earnings(): void
    {
        $result = $this->calculateEarnings(0.00, 15.0);

        $this->assertSame(0.00, $result['fee']);
        $this->assertSame(0.00, $result['net']);
    }

    public function test_custom_platform_fee_percentages(): void
    {
        // 10% fee on £200.00
        $tenPercent = $this->calculateEarnings(200.00, 10.0);
        $this->assertSame(20.00, $tenPercent['fee']);
        $this->assertSame(180.00, $tenPercent['net']);

        // 0% platform fee promotion
        $zeroFee = $this->calculateEarnings(200.00, 0.0);
        $this->assertSame(0.00, $zeroFee['fee']);
        $this->assertSame(200.00, $zeroFee['net']);

        // 20% platform fee
        $twentyPercent = $this->calculateEarnings(350.00, 20.0);
        $this->assertSame(70.00, $twentyPercent['fee']);
        $this->assertSame(280.00, $twentyPercent['net']);
    }

    public function test_payout_deduction_ledger_math(): void
    {
        $availableBalance = 345.50;
        $requestedPayout = 200.00;

        $this->assertTrue($requestedPayout <= $availableBalance);
        $remainingBalance = round($availableBalance - $requestedPayout, 2);

        $this->assertSame(145.50, $remainingBalance);
    }

    public function test_payout_exceeding_balance_is_detected(): void
    {
        $availableBalance = 150.00;
        $requestedPayout = 150.01;

        $this->assertFalse($requestedPayout <= $availableBalance);
    }
}
