/**
 * @file tests/unit/qr-diary-service.test.ts
 * @description Verifies bookingService.checkAvailability preserves empty diary responses instead of fabricating fake dates.
 */

import { describe, it, expect, spyOn, afterEach } from "bun:test";
import * as apiClientMod from "@/lib/api/client";
import { bookingService } from "@/lib/api/services/booking.service";

describe("bookingService.checkAvailability (QR Diary Strictness)", () => {
  let apiSpy: ReturnType<typeof spyOn> | null = null;

  afterEach(() => {
    apiSpy?.mockRestore();
    apiSpy = null;
  });

  it("preserves empty dates [] from backend instead of generating fake upcoming dates", async () => {
    let capturedBody: Record<string, unknown> = {};
    apiSpy = spyOn(apiClientMod, "apiClient").mockImplementation((async (
      _endpoint: string,
      options?: { body?: Record<string, unknown> }
    ) => {
      if (options?.body) {
        capturedBody = options.body;
      }
      return {
        success: true,
        message: "This engineer currently has no available diary slots.",
        data: {
          covered: true,
          is_qr_scoped: true,
          postcode: "G40 2AA",
          engineers_count: 1,
          dates: [],
          time_slots: [],
        },
      };
    }) as typeof apiClientMod.apiClient);

    const result = await bookingService.checkAvailability("G40 2AA", "brian-glasgow");
    expect(capturedBody.engineer_slug).toBe("brian-glasgow");
    expect(result.covered).toBe(true);
    expect(result.dates).toEqual([]);
    expect(result.time_slots).toEqual([]);
  });

  it("returns covered=false and empty dates when QR diary request fails instead of fabricating local slots", async () => {
    apiSpy = spyOn(apiClientMod, "apiClient").mockImplementation((async () => {
      throw new Error("Network unavailable");
    }) as typeof apiClientMod.apiClient);

    const result = await bookingService.checkAvailability("G40 2AA", "brian-glasgow");
    expect(result.covered).toBe(false);
    expect(result.dates).toEqual([]);
    expect(result.time_slots).toEqual([]);
  });
});
