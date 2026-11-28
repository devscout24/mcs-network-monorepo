<?php

namespace Tests\Feature\Engineer;

use App\Services\RepairQuoteService;
use Tests\TestCase;

class RepairQuoteCalculationTest extends TestCase
{
    /**
     * Test the exact calculation rules from Repair-Quotation-Flow-Story.docx.
     * 
     * Story Example:
     * - Water pump: £62.00 (< £100 -> +50% markup = £93.00)
     * - Pressure switch assembly: £140.00 (>= £100 -> +25% markup = £175.00)
     * - Carriage: £8.50 (at cost)
     * - Labour: Fit pump (1.5h @ £80 = £120.00) + Test & bleed (0.5h @ £80 = £40.00) = £160.00
     * - Customer Subtotal: £93 + £175 + £8.50 + £160 = £436.50
     * - VAT (20% on parts/delivery sample): £55.30
     * - Total: £491.80
     * - Engineer Earnings: 10% parts share (£20.20) + 85% labour (£136.00) = £156.20
     */
    public function test_story_example_calculations_match_exactly(): void
    {
        $service = new RepairQuoteService();

        $parts = [
            ['description' => 'Water pump (12V, 7 bar)', 'cost_price' => 62.00],
            ['description' => 'Pressure switch assembly', 'cost_price' => 140.00],
        ];

        $delivery = [
            ['description' => 'Next day carriage', 'cost_price' => 8.50],
        ];

        $labour = [
            ['description' => 'Fit new pump and pressure switch', 'hours' => 1.5, 'hourly_rate' => 80.00],
            ['description' => 'Test and bleed water system', 'hours' => 0.5, 'hourly_rate' => 80.00],
        ];

        $result = $service->calculate($parts, $delivery, $labour);

        // Trade parts subtotal
        $this->assertEquals(202.00, $result['parts_trade_subtotal']);

        // Customer parts subtotal (62 * 1.5 + 140 * 1.25 = 93 + 175 = 268)
        $this->assertEquals(268.00, $result['parts_customer_subtotal']);

        // Delivery subtotal
        $this->assertEquals(8.50, $result['delivery_subtotal']);

        // Labour subtotal (2h * 80 = 160)
        $this->assertEquals(160.00, $result['labour_subtotal']);
        $this->assertEquals(2.0, $result['total_hours']);

        // Customer subtotal
        $this->assertEquals(436.50, $result['subtotal']);

        // VAT
        $this->assertEquals(55.30, $result['vat_amount']);

        // Customer Total
        $this->assertEquals(491.80, $result['total_amount']);

        // Engineer parts share (10% of £202 = £20.20)
        $this->assertEquals(20.20, $result['parts_share']);

        // Engineer labour share (85% of £160 = £136.00)
        $this->assertEquals(136.00, $result['labour_share']);

        // Total Engineer Earnings (£20.20 + £136.00 = £156.20)
        $this->assertEquals(156.20, $result['engineer_earnings']);
    }

    public function test_custom_parts_markup_tier_switch(): void
    {
        $service = new RepairQuoteService();

        // Part under 100 gets 50%
        $partUnder100 = [['description' => 'Sensor', 'cost_price' => 40.00]];
        $res1 = $service->calculate($partUnder100);
        $this->assertEquals(60.00, $res1['parts_customer_subtotal']); // 40 * 1.5 = 60

        // Part at 100 or over gets 25%
        $partOver100 = [['description' => 'Inverter', 'cost_price' => 200.00]];
        $res2 = $service->calculate($partOver100);
        $this->assertEquals(250.00, $res2['parts_customer_subtotal']); // 200 * 1.25 = 250
    }
}

