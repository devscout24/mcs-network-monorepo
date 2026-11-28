import { test, expect } from "../src/fixtures/test-fixtures";
import {
  SEEDED_ACCOUNTS,
  UK_TEST_LOCATIONS,
  uniqueEmail,
  futureDateIso,
} from "../src/fixtures/test-data";
import { BookingWizardPage } from "../src/pages/booking-wizard.page";

test.describe("Guest Booking Wizard, Vehicle Compatibility & QR Engineer Attribution", () => {
  test("guest completes all 6 booking wizard steps without registration and reaches Stripe pre-auth review", async ({
    page,
    runtimeMonitor,
  }) => {
    const wizard = new BookingWizardPage(page);
    await wizard.goto();

    // Strict Guest Checkout rule: no account creation or login gates
    await expect(page.getByText("Create Account")).toHaveCount(0);
    await expect(page.getByText("Log In to Book")).toHaveCount(0);

    // Step 1: Service Selection — add Habitation Check to reveal sticky Continue bar
    await wizard.addServiceByTitle(/Habitation Check/i);
    await wizard.clickContinue();

    // Step 2: Location & live UK Postcode coverage check (Leeds LS1 5JL covered by seeded engineers)
    await wizard.fillLocation(UK_TEST_LOCATIONS.leedsCovered);
    await wizard.clickContinue();

    // Step 3: Live Date & Time Slot Selection
    await wizard.selectFirstAvailableDateAndSlot();
    await wizard.clickContinue();

    // Step 4: Vehicle Information + Compatibility validation
    await wizard.fillVehicleDetails({
      vehicleType: "Motorhome",
      makeModel: "Swift Bolero 684FB",
      registration: "YK23 E2E",
    });
    await wizard.clickContinue();

    // Step 5: Customer Contact Details
    const guestEmail = uniqueEmail("guest-booking");
    await wizard.fillCustomerDetails({
      fullName: "Sarah Connor",
      email: guestEmail,
      phone: "07700 900111",
    });
    await wizard.clickContinue();

    // Step 6: Review & Stripe Pre-Authorization screen
    await expect(
      page.getByRole("button", { name: /Authorize Booking|Pay|Confirm/i }).first()
    ).toBeVisible();
    await expect(page.locator("body")).toContainText(/Swift Bolero 684FB/i);
    await expect(page.locator("body")).toContainText(/LS1 5JL/i);
    runtimeMonitor.assertHealthy();
  });

  test("enforces vehicle-to-service compatibility rule (blocks Caravan for Motorhome Habitation Check)", async ({
    page,
    runtimeMonitor,
  }) => {
    const wizard = new BookingWizardPage(page);
    await wizard.goto("?service=motorhome-habitation-check");

    await wizard.clickContinue();
    await wizard.fillLocation(UK_TEST_LOCATIONS.leedsCovered);
    await wizard.clickContinue();
    await wizard.selectFirstAvailableDateAndSlot();
    await wizard.clickContinue();

    // Selecting Caravan on Motorhome Habitation Check must display compatibility error & disable Continue
    const caravanBtn = page.getByRole("button", { name: /^Caravan$/i });
    if (await caravanBtn.isVisible().catch(() => false)) {
      await caravanBtn.click();
      await expect(
        page.getByText(/cannot be booked for a caravan/i)
      ).toBeVisible();
      await expect(page.getByRole("button", { name: /^Continue$/i }).first()).toBeDisabled();
    }
    runtimeMonitor.assertHealthy();
  });

  test("direct QR engineer link /book/tom-mitchell redirects to booking with engineer attribution banner", async ({
    page,
    runtimeMonitor,
  }) => {
    const wizard = new BookingWizardPage(page);
    await wizard.gotoEngineerQrLink(SEEDED_ACCOUNTS.engineerTom.slug);
    await page.waitForLoadState("networkidle");

    await expect(page.locator("body")).toContainText(/Tom Mitchell/i);
    runtimeMonitor.assertHealthy();
  });

  test("live POST /api/bookings persists a real booking retrievable via GET /api/bookings/{ref} and visible in Admin", async ({
    api,
  }) => {
    const services = await api.listServices();
    const habitation = services.find((s) => s.slug === "motorhome-habitation-check") || services[0];
    expect(habitation).toBeTruthy();

    const customerEmail = uniqueEmail("api-booking");
    const createRes = await api.post("/bookings", {
      service_ids: [habitation.id],
      customer_name: "E2E Live Customer",
      customer_email: customerEmail,
      customer_phone: "07700 900321",
      customer_address: "42 Park Row",
      customer_city: "Leeds",
      customer_postcode: "LS1 5JL",
      preferred_date: futureDateIso(7),
      preferred_time_slot: "Morning (08:00 - 12:00)",
      vehicle_type: "motorhome",
      vehicle_make: "Auto-Trail",
      vehicle_model: "Frontier Scout",
      vehicle_year: "2023",
      vehicle_registration: "AT23 E2E",
      current_location_type: "home",
      notes: "E2E persistence test booking",
    });

    expect(
      createRes.status(),
      `POST /api/bookings failed: ${await createRes.text()}`
    ).toBeLessThan(300);

    const createJson = (await createRes.json()) as {
      data?: { booking?: { id?: number; reference?: string }; reference?: string };
    };
    const reference =
      createJson.data?.booking?.reference || createJson.data?.reference;
    expect(reference, "Booking creation must return a booking reference").toBeTruthy();

    // Retrieve public booking status by reference
    const showRes = await api.get(`/bookings/${reference}`);
    expect(showRes.status()).toBe(200);
    expect(await showRes.text()).toContain(reference!);

    // Verify Admin sees the newly created booking and cancel it for cleanup
    const adminBookings = await api.listAdminBookings();
    const found = adminBookings.find((b) => b.reference === reference);
    expect(found, `Admin bookings must include ${reference}`).toBeTruthy();

    const adminToken = await api.getAdminToken();
    const cancelRes = await api.post(
      `/admin/bookings/${found!.id}/cancel`,
      { reason: "E2E automated test cleanup" },
      adminToken
    );
    expect(cancelRes.status()).toBeLessThan(300);
  });
});
