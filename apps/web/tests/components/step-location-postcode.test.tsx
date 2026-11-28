/**
 * @file tests/components/step-location-postcode.test.tsx
 * @description Component integration tests for StepLocation UK postcode lookup
 * (postcodes.io town auto-fill + Ideal Postcodes address dropdown + manual fallback)
 * and StepVehicle Twin Axle Caravan compatibility.
 */

import { describe, it, expect, mock, beforeEach, afterEach } from "bun:test";
import React, { useState } from "react";
import { renderComponent, cleanupDom, fireClick, fireChange } from "../dom-helper";
import type { BookingLocation, BookingServiceOption, PostcodeLookupResult } from "@/interface/booking";

let mockLookupResult: PostcodeLookupResult | null = null;
const mockLookupPostcode = mock(async (_postcode: string) => mockLookupResult);
const mockCheckAvailability = mock(async (_postcode: string) => ({
  covered: true,
  postcode: "G40 2AA",
  message: "Covered",
}));

mock.module("@/lib/api/services/booking.service", () => ({
  bookingService: {
    getBookingServices: mock(async () => []),
    lookupPostcode: mockLookupPostcode,
    checkAvailability: mockCheckAvailability,
  },
}));

import { StepLocation } from "@/components/booking/step-location";
import { StepVehicle } from "@/components/booking/step-vehicle";

const TWIN_AXLE_SERVICE: BookingServiceOption = {
  id: "twin-axle-caravan-servicing",
  title: "Twin Axle Caravan Servicing",
  description: "Full annual servicing for twin axle tourers.",
  priceLabel: "From £320",
  priceValue: 320,
  isTbc: false,
};

function StepLocationHarness({ initial }: { initial?: Partial<BookingLocation> }) {
  const [location, setLocation] = useState<BookingLocation>({
    addressLine1: "",
    addressLine2: "",
    townCity: "",
    postcode: "",
    ...initial,
  });

  return (
    <StepLocation
      location={location}
      selectedServices={[TWIN_AXLE_SERVICE]}
      onUpdateLocation={(fields) => setLocation((prev) => ({ ...prev, ...fields }))}
      onContinue={() => {}}
      onBack={() => {}}
      onChangeServices={() => {}}
    />
  );
}

describe("StepLocation Postcode Lookup & Ideal Postcodes Dropdown", () => {
  beforeEach(() => {
    mockLookupPostcode.mock.calls.length = 0;
    mockCheckAvailability.mock.calls.length = 0;
    mockLookupResult = null;
  });

  afterEach(async () => {
    await cleanupDom();
  });

  it("auto-fills Town / City from postcodes.io and prompts manual street entry when no address list is returned", async () => {
    mockLookupResult = {
      postcode: "G40 2AA",
      town: "Glasgow City",
      county: "Scotland",
      country: "Scotland",
      addresses: [],
    };

    const { querySelector, findByText } = await renderComponent(
      <StepLocationHarness initial={{ postcode: "G40 2AA" }} />
    );

    const findBtn = Array.from(querySelector("form")?.querySelectorAll("button") ?? []).find((b) =>
      b.textContent?.includes("Find address")
    );
    expect(findBtn).toBeDefined();

    await fireClick(findBtn ?? null);

    expect(mockLookupPostcode).toHaveBeenCalledWith("G40 2AA");
    const townInput = querySelector("#townCity") as HTMLInputElement | null;
    expect(townInput?.value).toBe("Glasgow City");
    expect(
      findByText("Postcode confirmed. Please enter your house number and street below.") !== null
    ).toBe(true);
  });

  it("renders address dropdown when Ideal Postcodes returns UK addresses and populates all address fields on select", async () => {
    mockLookupResult = {
      postcode: "EH1 1YZ",
      town: "Edinburgh",
      county: "Scotland",
      country: "Scotland",
      addresses: [
        {
          line1: "10 Princes Street",
          line2: "New Town",
          town: "EDINBURGH",
          label: "10 Princes Street, New Town, EDINBURGH",
        },
        {
          line1: "12 Princes Street",
          line2: "",
          town: "EDINBURGH",
          label: "12 Princes Street, EDINBURGH",
        },
      ],
    };

    const { querySelector } = await renderComponent(
      <StepLocationHarness initial={{ postcode: "EH1 1YZ" }} />
    );

    const findBtn = Array.from(querySelector("form")?.querySelectorAll("button") ?? []).find((b) =>
      b.textContent?.includes("Find address")
    );
    await fireClick(findBtn ?? null);

    const select = querySelector('select[aria-label="Select your address"]') as HTMLSelectElement | null;
    expect(select !== null).toBe(true);
    expect(select?.options.length).toBe(3); // placeholder + 2 addresses

    await fireChange(select, "0");

    expect((querySelector("#addressLine1") as HTMLInputElement | null)?.value).toBe("10 Princes Street");
    expect((querySelector("#addressLine2") as HTMLInputElement | null)?.value).toBe("New Town");
    expect((querySelector("#townCity") as HTMLInputElement | null)?.value).toBe("EDINBURGH");
  });

  it("shows a helpful error with manual entry fallback when postcode is not found", async () => {
    mockLookupResult = null;

    const { querySelector, findByText } = await renderComponent(
      <StepLocationHarness initial={{ postcode: "ZZ9 9ZZ" }} />
    );

    const findBtn = Array.from(querySelector("form")?.querySelectorAll("button") ?? []).find((b) =>
      b.textContent?.includes("Find address")
    );
    await fireClick(findBtn ?? null);

    expect(findByText(/couldn't find that postcode/i) !== null).toBe(true);
  });
});

describe("StepVehicle Twin Axle Caravan Compatibility", () => {
  afterEach(async () => {
    await cleanupDom();
  });

  it("defaults vehicle type to caravan when Twin Axle Caravan Servicing is selected", async () => {
    const updatedTypes: string[] = [];

    await renderComponent(
      <StepVehicle
        vehicle={{ makeModel: "Swift Conqueror", registration: "CR23 TWN", vehicle_type: "motorhome" }}
        selectedServices={[TWIN_AXLE_SERVICE]}
        location={{ addressLine1: "10 High St", townCity: "Glasgow", postcode: "G40 2AA" }}
        selectedDate={{ id: "2026-12-10", dayOfWeek: "THU", dayNumber: "10", fullDateString: "Thu 10 Dec" }}
        selectedTimeSlot={{ id: "morning", title: "Morning", timeRange: "8:00 AM – 12:00 PM" }}
        onUpdateVehicle={(fields) => {
          if (fields.vehicle_type) updatedTypes.push(fields.vehicle_type);
        }}
        onContinue={() => {}}
        onBack={() => {}}
        onEditBookingSoFar={() => {}}
      />
    );

    expect(updatedTypes).toContain("caravan");
  });
});
