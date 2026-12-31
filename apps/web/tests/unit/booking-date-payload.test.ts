/**
 * @file tests/unit/booking-date-payload.test.ts
 * @description Verifies createBooking sends an exact ISO date so January bookings made in December keep the right year.
 */

import { describe, it, expect, spyOn, afterEach } from "bun:test";
import * as apiClientMod from "@/lib/api/client";
import { INITIAL_BOOKING_FORM_DATA } from "@/constants/booking";
import { bookingService } from "@/lib/api/services/booking.service";

describe("bookingService year-end dates & nearby fallback", () => {
  let apiSpy: ReturnType<typeof spyOn> | null = null;

  afterEach(() => {
    apiSpy?.mockRestore();
    apiSpy = null;
  });

  function captureBody(data: unknown) {
    const captured: { body?: Record<string, unknown> } = {};
    apiSpy = spyOn(apiClientMod, "apiClient").mockImplementation((async (
      _endpoint: string,
      options?: { body?: Record<string, unknown> }
    ) => {
      captured.body = options?.body;
      return { success: true, message: "ok", data };
    }) as typeof apiClientMod.apiClient);
    return captured;
  }

  it("sends preferred_date with the year taken from the selected date id", async () => {
    const captured = captureBody({ booking: { reference: "MCS-1" } });

    await bookingService.createBooking({
      ...INITIAL_BOOKING_FORM_DATA,
      selectedDateId: "2027-01-06",
      selectedDate: { id: "2027-01-06", dayOfWeek: "WED", dayNumber: "6", fullDateString: "Wed 6 Jan" },
    });

    expect(captured.body?.preferred_date).toBe("2027-01-06");
  });

  it("passes the nearby-engineer flag from the backend to the wizard", async () => {
    captureBody({ covered: true, is_nearby_fallback: true, dates: [], time_slots: [] });

    const result = await bookingService.checkAvailability("G40 2AA", "philip-chambers");

    expect(result.is_nearby_fallback).toBe(true);
  });
});
