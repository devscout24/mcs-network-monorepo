/**
 * @file tests/components/qr-diary-availability.test.tsx
 * @description Verifies StepSchedule renders engineer-specific empty-diary messaging and per-date time slots accurately.
 */

import { describe, it, expect, afterEach } from "bun:test";
import React from "react";
import { renderComponent, cleanupDom } from "../dom-helper";
import { StepSchedule } from "@/components/booking/step-schedule";
import type { BookingDateOption, BookingTimeSlotOption } from "@/interface/booking";

describe("StepSchedule QR Diary & Per-Date Time Slots", () => {
  afterEach(async () => {
    await cleanupDom();
  });

  it("renders engineer-specific empty-diary message and disables Continue when dates is empty", async () => {
    const { container, querySelector } = await renderComponent(
      <StepSchedule
        dates={[]}
        timeSlots={[]}
        selectedDateId=""
        selectedTimeSlotId=""
        assignedEngineerName="Brian Shields"
        location={{ addressLine1: "4 Rogart St", townCity: "Glasgow", postcode: "G40 2AA" }}
        selectedServices={[{ id: "hab", title: "Habitation Check", description: "", priceLabel: "From £269" }]}
        onSelectDate={() => {}}
        onSelectTimeSlot={() => {}}
        onContinue={() => {}}
        onBack={() => {}}
        onChangePrevious={() => {}}
      />
    );

    expect(container.textContent).toContain("No available diary slots for Brian Shields");
    const continueBtn = Array.from(container.querySelectorAll("button")).find(
      (b) => b.textContent?.trim() === "Continue"
    ) as HTMLButtonElement | undefined;
    expect(continueBtn?.disabled).toBe(true);
    expect(querySelector('[aria-label*="Evening"]')).toBeNull();
  });

  it("renders only the time slots actually open for the chosen date (e.g. Morning only)", async () => {
    const dates: BookingDateOption[] = [
      {
        id: "2026-12-14",
        dayOfWeek: "MON",
        dayNumber: "14",
        fullDateString: "Mon 14 Dec",
        time_slots: [{ id: "morning", title: "Morning", timeRange: "8:00 AM – 12:00 PM" }],
      },
    ];
    const morningOnly: BookingTimeSlotOption[] = [
      { id: "morning", title: "Morning", timeRange: "8:00 AM – 12:00 PM" },
    ];

    const { querySelector } = await renderComponent(
      <StepSchedule
        dates={dates}
        timeSlots={morningOnly}
        selectedDateId="2026-12-14"
        selectedTimeSlotId="morning"
        assignedEngineerName="Brian Shields"
        location={{ addressLine1: "4 Rogart St", townCity: "Glasgow", postcode: "G40 2AA" }}
        selectedServices={[{ id: "hab", title: "Habitation Check", description: "", priceLabel: "From £269" }]}
        onSelectDate={() => {}}
        onSelectTimeSlot={() => {}}
        onContinue={() => {}}
        onBack={() => {}}
        onChangePrevious={() => {}}
      />
    );

    expect(querySelector('[aria-label*="Morning"]') !== null).toBe(true);
    expect(querySelector('[aria-label*="Afternoon"]')).toBeNull();
    expect(querySelector('[aria-label*="Evening"]')).toBeNull();
  });

  it("tells the customer when dates belong to a nearby engineer", async () => {
    const { querySelector } = await renderComponent(
      <StepSchedule
        dates={[{ id: "2027-01-06", dayOfWeek: "WED", dayNumber: "6", fullDateString: "Wed 6 Jan 2027" }]}
        timeSlots={[{ id: "morning", title: "Morning", timeRange: "8:00 AM – 12:00 PM" }]}
        selectedDateId="2027-01-06"
        selectedTimeSlotId="morning"
        assignedEngineerName="Brian Shields"
        nearbyFallbackMessage="Brian Shields is not available. These dates are with another certified MCS engineer near you."
        location={{ addressLine1: "4 Rogart St", townCity: "Glasgow", postcode: "G40 2AA" }}
        selectedServices={[{ id: "hab", title: "Habitation Check", description: "", priceLabel: "From £269" }]}
        onSelectDate={() => {}}
        onSelectTimeSlot={() => {}}
        onContinue={() => {}}
        onBack={() => {}}
        onChangePrevious={() => {}}
      />
    );

    expect(querySelector('[role="status"]')?.textContent).toContain("another certified MCS engineer near you");
  });

  it("shows the engineer's days off in date order as disabled Unavailable days", async () => {
    const day = (id: string, dayOfWeek: string) => ({
      id, dayOfWeek, dayNumber: String(Number(id.slice(8))), fullDateString: id,
    });
    const { container } = await renderComponent(
      <StepSchedule
        dates={[day("2027-01-06", "WED"), day("2027-01-08", "FRI")]}
        unavailableDates={[day("2027-01-07", "THU")]}
        timeSlots={[{ id: "morning", title: "Morning", timeRange: "8:00 AM – 12:00 PM" }]}
        selectedDateId="2027-01-06"
        selectedTimeSlotId="morning"
        location={{ addressLine1: "4 Rogart St", townCity: "Glasgow", postcode: "G40 2AA" }}
        selectedServices={[{ id: "hab", title: "Habitation Check", description: "", priceLabel: "From £269" }]}
        onSelectDate={() => {}}
        onSelectTimeSlot={() => {}}
        onContinue={() => {}}
        onBack={() => {}}
        onChangePrevious={() => {}}
      />
    );

    const buttons = Array.from(container.querySelectorAll("button")).filter((b) =>
      /^(WED|THU|FRI)/.test(b.textContent ?? "")
    ) as HTMLButtonElement[];
    expect(buttons.map((b) => b.disabled)).toEqual([false, true, false]);
    expect(buttons[1].textContent).toContain("Unavailable");
  });
});
