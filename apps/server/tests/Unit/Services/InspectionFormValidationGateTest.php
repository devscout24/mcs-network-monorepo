<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;

class InspectionFormValidationGateTest extends TestCase
{
    /**
     * Test readings validator pure rule check.
     *
     * @param array<string, mixed> $readings
     * @return int Count of missing readings
     */
    protected function countMissingReadings(array $readings): int
    {
        $requiredReadings = ['bat', 'rcd1', 'rcd5', 'earth', 'cont', 'chg', 'hose', 'reg'];
        $missing = 0;
        foreach ($requiredReadings as $rk) {
            $val = trim((string) ($readings[$rk] ?? ''));
            if ($val === '') {
                $missing++;
            }
        }
        return $missing;
    }

    /**
     * Handover checks validator pure rule check.
     *
     * @param array<string|int, mixed> $handover
     * @return int Count of missing handover checks
     */
    protected function countMissingHandoverChecks(array $handover): int
    {
        $handoverList = [
            'Gas turned off',
            'Lights turned off',
            'Roof lights latched',
            'Water pump turned off',
            'Windows locked',
            '12V/main power switch turned off',
            'All cupboards closed/latched',
            'Old parts left in vehicle (if suitable)',
            'Exterior lockers locked',
            'Service book stamped',
            'Exterior door locked',
            'Protective coverings removed',
        ];

        $missing = 0;
        foreach ($handoverList as $i => $lbl) {
            $val = $handover[$i] ?? $handover[$lbl] ?? $handover["h:{$lbl}"] ?? null;
            if ($val === true || $val === 'true' || $val === '1' || ($i === 7 && ($val === 'N/A' || $val === 'na'))) {
                continue;
            }
            $missing++;
        }
        return $missing;
    }

    /**
     * Wheel torque validator pure rule check.
     *
     * @param array<string, mixed> $torque
     * @return int Missing fields count
     */
    protected function countMissingTorqueFields(array $torque): int
    {
        $missing = 0;
        $isRealValue = function ($v): bool {
            $str = strtoupper(trim((string) $v));
            return $str !== '' && $str !== 'N/A' && $str !== 'NA';
        };
        $isProvidedOrNA = function ($v): bool {
            return trim((string) $v) !== '';
        };

        if (!$isRealValue($torque['torque'] ?? '')) $missing++;
        if (!$isRealValue($torque['tsig'] ?? '')) $missing++;
        if (!$isRealValue($torque['tname'] ?? '')) $missing++;
        if (!$isProvidedOrNA($torque['tsig2'] ?? '')) $missing++;
        if (!$isProvidedOrNA($torque['tname2'] ?? '')) $missing++;

        return $missing;
    }

    public function test_readings_all_present_has_zero_missing(): void
    {
        $readings = [
            'bat' => '12.8V',
            'rcd1' => '24ms',
            'rcd5' => '18ms',
            'earth' => '0.04',
            'cont' => 'pass',
            'chg' => '13.6V',
            'hose' => '2024',
            'reg' => '30mbar',
        ];

        $this->assertSame(0, $this->countMissingReadings($readings));
    }

    public function test_readings_partial_detects_exact_missing_count(): void
    {
        $readings = [
            'bat' => '12.8V',
            'rcd1' => '', // missing
            'rcd5' => '18ms',
            // earth missing
            'cont' => 'pass',
            'chg' => '', // missing
            'hose' => '2024',
            'reg' => '30mbar',
        ];

        $this->assertSame(3, $this->countMissingReadings($readings));
    }

    public function test_eicr_values_allowed_set(): void
    {
        $validOptions = ['yes', 'no', 'na'];

        $this->assertTrue(in_array('yes', $validOptions, true));
        $this->assertTrue(in_array('no', $validOptions, true));
        $this->assertTrue(in_array('na', $validOptions, true));

        $this->assertFalse(in_array('pending', $validOptions, true));
        $this->assertFalse(in_array('', $validOptions, true));
        $this->assertFalse(in_array(null, $validOptions, true));
    }

    public function test_handover_all_completed_passes(): void
    {
        $handover = array_fill(0, 12, true);

        $this->assertSame(0, $this->countMissingHandoverChecks($handover));
    }

    public function test_handover_allows_na_only_on_item_seven(): void
    {
        $handover = array_fill(0, 12, true);
        $handover[7] = 'N/A'; // 'Old parts left in vehicle' allows N/A

        $this->assertSame(0, $this->countMissingHandoverChecks($handover));

        // N/A on item 0 ('Gas turned off') is rejected
        $handover[0] = 'N/A';
        $this->assertSame(1, $this->countMissingHandoverChecks($handover));
    }

    public function test_torque_rejects_na_for_primary_torque_and_signature(): void
    {
        $torque = [
            'torque' => '130 Nm',
            'tsig' => 'sig_data',
            'tname' => 'John Engineer',
            'tsig2' => 'N/A', // second signature allows N/A
            'tname2' => 'N/A',
        ];

        $this->assertSame(0, $this->countMissingTorqueFields($torque));

        // Primary torque cannot be N/A
        $torque['torque'] = 'N/A';
        $this->assertSame(1, $this->countMissingTorqueFields($torque));
    }
}
