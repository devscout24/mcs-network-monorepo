/**
 * @file src/lib/repair-quote/calculations.ts
 * @description Pure calculation engine for Figma Flow 3: Repair Quote.
 * Implements the verified business rules, tier markups, VAT, and engineer pot distribution.
 */

import type {
  RepairPartLine,
  RepairLabourLine,
  RepairDeliveryLine,
  RepairQuoteCalculations,
} from "@/interface/repair-quote";

export const REPAIR_RULES = {
  calloutCharge: 75.0, // £75.00 call-out charge
  labourRatePerHour: 80.0, // £80.00 / hour fixed rate
  platformFeePercent: 15.0, // 15% platform fee on labour
  vatRatePercent: 20.0, // 20% standard UK VAT
  markupThreshold: 100.0, // £100 cost threshold
  markupLowTierPercent: 50.0, // 50% markup for parts < £100
  markupHighTierPercent: 25.0, // 25% markup for parts >= £100
  engineerPartSharePercent: 10.0, // 10% of trade part cost to engineer
  calloutDeductible: false, // Standard rule per spec
};

/**
 * Calculates customer markup percentage for a single part line.
 */
export function calculatePartMarkupPercent(cost: number): number {
  const safeCost = Number(cost) || 0;
  return safeCost >= REPAIR_RULES.markupThreshold
    ? REPAIR_RULES.markupHighTierPercent
    : REPAIR_RULES.markupLowTierPercent;
}

/**
 * Calculates selling price to customer for a part line.
 */
export function calculatePartSellPrice(cost: number): number {
  const safeCost = Number(cost) || 0;
  const markup = calculatePartMarkupPercent(safeCost);
  return safeCost * (1 + markup / 100);
}

/**
 * Rounds hours to quarter-hour precision (0.25).
 */
export function roundToQuarterHour(hours: number): number {
  return Math.round((Number(hours) || 0) * 4) / 4;
}

/**
 * Format currency with GBP symbol and 2 decimals.
 */
export function formatGbp(val: number): string {
  const safe = Math.round((Number(val) || 0) * 100) / 100;
  return `£${safe.toFixed(2)}`;
}

/**
 * Runs full calculation breakdown for a repair quote.
 */
export function calculateRepairTotals(
  parts: RepairPartLine[],
  delivery: RepairDeliveryLine[],
  labour: RepairLabourLine[],
  deductCallout: boolean = REPAIR_RULES.calloutDeductible
): RepairQuoteCalculations {
  // 1. Parts trade cost & customer sell price
  const partsCost = parts.reduce((sum, p) => sum + (Number(p.cost) || 0), 0);
  const partsSell = parts.reduce((sum, p) => sum + calculatePartSellPrice(p.cost), 0);
  const partsMarkup = partsSell - partsCost;

  // 2. Carriage / Delivery (charged by supplier, no markup)
  const deliveryCost = delivery.reduce((sum, d) => sum + (Number(d.cost) || 0), 0);

  // 3. Labour
  const labourHours = labour.reduce((sum, l) => sum + roundToQuarterHour(l.hours), 0);
  const labourTotal = labourHours * REPAIR_RULES.labourRatePerHour;

  // 4. VAT: 20% on parts sell + delivery (goods/materials and carriage)
  const vatBase = partsSell + deliveryCost;
  const vatAmount = (vatBase * REPAIR_RULES.vatRatePercent) / 100;

  // 5. Customer Total
  const quoteTotal = partsSell + deliveryCost + labourTotal + vatAmount;

  // 6. Callout deduction if applicable
  const calloutCharge = REPAIR_RULES.calloutCharge;
  const calloutCredit = deductCallout ? Math.min(calloutCharge, quoteTotal) : 0;
  const amountDue = Math.max(0, quoteTotal - calloutCredit);

  // 7. Engineer Earnings Breakdown
  const engineerPartsShare = (partsCost * REPAIR_RULES.engineerPartSharePercent) / 100;
  const engineerLabourShare =
    labourTotal * (1 - REPAIR_RULES.platformFeePercent / 100);
  const engineerTotalEarnings = engineerPartsShare + engineerLabourShare;

  // 8. Platform Ledger
  const supplierVat = ((partsCost + deliveryCost) * REPAIR_RULES.vatRatePercent) / 100;
  const mcsPlatformKeeps =
    partsSell + labourTotal - partsCost - engineerPartsShare - engineerLabourShare;

  return {
    partsCost,
    partsSell,
    partsMarkup,
    deliveryCost,
    labourHours,
    labourTotal,
    vatAmount,
    quoteTotal,
    calloutCharge,
    calloutCredit,
    amountDue,
    engineerPartsShare,
    engineerLabourShare,
    engineerTotalEarnings,
    supplierVat,
    mcsPlatformKeeps,
  };
}
