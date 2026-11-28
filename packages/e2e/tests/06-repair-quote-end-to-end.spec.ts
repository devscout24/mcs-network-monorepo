import { test, expect } from "../src/fixtures/test-fixtures";
import { SEEDED_ACCOUNTS, futureDateIso, uniqueEmail } from "../src/fixtures/test-data";
import { EngineerPortalPage } from "../src/pages/engineer-portal.page";

test.describe("Repair Quotation End-to-End Flow (Engineer -> Guest Customer)", () => {
  test("public /repair-request page renders cleanly without requiring login", async ({
    page,
    runtimeMonitor,
  }) => {
    const res = await page.goto("/repair-request");
    expect(res?.status()).toBe(200);
    await page.waitForLoadState("networkidle");
    await expect(page.locator("body")).toContainText(/MCS NETWORK|Repair/i);
    runtimeMonitor.assertHealthy();
  });

  test("engineer calculates & submits a real repair quote and guest customer views & declines it via /quote/{token}", async ({
    page,
    engineerPage,
    api,
    runtimeMonitor,
  }) => {
    const adminToken = await api.getAdminToken();
    const tomToken = await api.getEngineerToken(SEEDED_ACCOUNTS.engineerTom.email);

    // Resolve Tom's engineer ID
    const tomMeRes = await api.get("/auth/engineer/me", tomToken);
    expect(tomMeRes.status()).toBe(200);
    const tomEngineerId = (
      (await tomMeRes.json()) as { data?: { engineer?: { id?: number } } }
    ).data?.engineer?.id;
    expect(tomEngineerId).toBeTruthy();

    // Create an isolated booking & job so seeded in-progress jobs stay untouched
    const services = await api.listServices();
    const repairSvc = services.find((s) => s.slug === "repairs") || services[0];
    const bookingRes = await api.post("/bookings", {
      service_ids: [repairSvc.id],
      customer_name: "E2E Repair Quote Customer",
      customer_email: uniqueEmail("repair-quote"),
      customer_phone: "07700 900888",
      customer_address: "22 Albion Street",
      customer_city: "Leeds",
      customer_postcode: "LS1 6HX",
      preferred_date: futureDateIso(4),
      preferred_time_slot: "Morning (08:00 - 12:00)",
      vehicle_type: "motorhome",
      vehicle_make: "Swift",
      vehicle_model: "Escape 694",
      vehicle_year: "2022",
      vehicle_registration: "SW22 E2E",
      current_location_type: "home",
    });
    expect(bookingRes.status(), await bookingRes.text()).toBeLessThan(300);
    const bookingData = (await bookingRes.json()) as {
      data?: { booking?: { id?: number; reference?: string } };
    };
    const bookingId = bookingData.data?.booking?.id;
    const reference = bookingData.data?.booking?.reference;
    expect(bookingId && reference).toBeTruthy();

    try {
      const assignRes = await api.post(
        `/admin/bookings/${bookingId}/assign-engineer`,
        { engineer_id: tomEngineerId },
        adminToken
      );
      expect(assignRes.status(), await assignRes.text()).toBeLessThan(300);

      const tomJobs = await api.listEngineerJobs(SEEDED_ACCOUNTS.engineerTom.email);
      const targetJob = tomJobs.find(
        (j) => (j.booking_reference || j.booking?.reference) === reference
      );
      expect(targetJob, `Expected assigned repair job for ${reference}`).toBeTruthy();

      const quotePayload = {
        parts: [
          { description: "Truma Combi Gas Valve Assembly (E2E)", cost_price: 120 },
        ],
        delivery: [
          { description: "Next-Day Courier", cost_price: 15 },
        ],
        labour: [
          { description: "Diagnostic & Valve Replacement", hours: 2, hourly_rate: 65 },
        ],
      };

      // 1. Live server-side calculation check
      const calcRes = await api.post(
        `/engineer/jobs/${targetJob!.id}/repair-quote/calculate`,
        quotePayload,
        tomToken
      );
      expect(calcRes.status(), await calcRes.text()).toBe(200);
      const calcJson = (await calcRes.json()) as {
        data?: { total_amount?: number; vat_amount?: number; engineer_earnings?: number };
      };
      expect(Number(calcJson.data?.total_amount)).toBeGreaterThan(0);
      expect(Number(calcJson.data?.vat_amount)).toBeGreaterThan(0);
      expect(Number(calcJson.data?.engineer_earnings)).toBeGreaterThan(0);

      // 2. Engineer opens the repair-quote UI for this job
      const portal = new EngineerPortalPage(engineerPage);
      await portal.gotoJobRepairQuote(targetJob!.id);
      await expect(engineerPage.locator("body")).toContainText(/Repair|Quote|Parts|Labour/i);

      // 3. Submit a real quote to get a live guest token
      const storeRes = await api.post(
        `/engineer/jobs/${targetJob!.id}/repair-quote`,
        quotePayload,
        tomToken
      );
      expect(storeRes.status(), await storeRes.text()).toBeLessThan(300);
      const storeJson = (await storeRes.json()) as {
        data?: { token?: string; quote_reference?: string };
      };
      const quoteToken = storeJson.data?.token;
      expect(quoteToken, "Repair quote creation must return a guest secret token").toBeTruthy();

      // 4. Guest customer opens /quote/{token} WITHOUT logging in
      const guestRes = await page.goto(`/quote/${quoteToken}`);
      expect(guestRes?.status()).toBe(200);
      await page.waitForLoadState("networkidle");

      await expect(page.locator("body")).toContainText(/Truma Combi Gas Valve Assembly \(E2E\)/i);
      await expect(page.locator("body")).toContainText(/Diagnostic & Valve Replacement/i);

      // 5. Public quote API & decline flow work cleanly
      const publicShow = await api.get(`/quotes/${quoteToken}`);
      expect(publicShow.status()).toBe(200);

      const declineRes = await api.post(`/quotes/${quoteToken}/decline`, {
        reason: "E2E automated test verification — declined cleanly",
      });
      expect(declineRes.status()).toBeLessThan(300);

      // Reloading guest page reflects declined state
      await page.reload();
      await page.waitForLoadState("networkidle");
      await expect(page.locator("body")).toContainText(/declined/i);
      runtimeMonitor.assertHealthy();
    } finally {
      if (bookingId) {
        await api.post(
          `/admin/bookings/${bookingId}/cancel`,
          { reason: "E2E repair quote cleanup" },
          adminToken
        );
      }
    }
  });
});
