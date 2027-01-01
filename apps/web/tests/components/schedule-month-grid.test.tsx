/**
 * @file tests/components/schedule-month-grid.test.tsx
 * @description Verifies the engineer schedule shows a full month, below Working Hours, across a year change.
 */

import { describe, it, expect, afterEach } from "bun:test";
import React, { act } from "react";
import { renderComponent, cleanupDom } from "../dom-helper";
import { buildMonthCells } from "@/components/dashboard/schedule-month-grid";
import { ScheduleView, mergeScheduleDays } from "@/components/dashboard/schedule-view";
import type { DaySchedule } from "@/interface/dashboard";

/** 120 days from Mon 30 Nov 2026, as the API returns for December, with 31 Dec as today. */
const days: DaySchedule[] = Array.from({ length: 120 }, (_, i) => {
  const date = new Date(Date.UTC(2026, 10, 30 + i)).toISOString().slice(0, 10);
  return { id: `day-${date}`, date, dayOfWeek: "", dayNumber: Number(date.slice(8)), isToday: date === "2026-12-31" };
});

describe("Schedule month calendar", () => {
  afterEach(async () => {
    await cleanupDom();
  });

  it("places the 1st under the correct weekday and includes every date", () => {
    const january = buildMonthCells("2027-01"); // starts on a Friday

    expect(january.indexOf("2027-01-01")).toBe(4);
    expect(january.filter(Boolean).length).toBe(31);
    expect(january.length % 7).toBe(0);
  });

  it("shows Working Hours above the whole month and moves from December to January", async () => {
    const { container } = await renderComponent(<ScheduleView days={days} />);
    const text = container.textContent ?? "";

    expect(text.indexOf("Working Hours")).toBeLessThan(text.indexOf("December 2026"));
    expect(container.querySelectorAll("[data-date]").length).toBe(31);
    expect(container.querySelector('[title="Edit availability for 2026-12-30"]')).toBeNull();
    expect(container.querySelector('[title="Edit availability for 2026-12-31"]') !== null).toBe(true);

    const next = Array.from(container.querySelectorAll("button")).find((b) => b.textContent === "Next Month");
    await act(async () => {
      next?.click();
    });

    expect(container.textContent).toContain("January 2027");
    expect(container.querySelector('[title="Edit availability for 2027-01-07"]') !== null).toBe(true);
  });

  it("keeps earlier days of the month when a save returns only the current week onwards", () => {
    const merged = mergeScheduleDays(days, [{ ...days[31], isUnavailable: true }]);

    expect(merged.length).toBe(120);
    expect(merged[0].date).toBe("2026-11-30");
    expect(merged[31].isUnavailable).toBe(true);
  });
});
