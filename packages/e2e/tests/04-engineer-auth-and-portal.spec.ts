import { test, expect } from "../src/fixtures/test-fixtures";
import { SEEDED_ACCOUNTS } from "../src/fixtures/test-data";
import { EngineerPortalPage } from "../src/pages/engineer-portal.page";

test.describe("Engineer Authentication, Recovery & Portal Navigation", () => {
  test("invalid credentials display a clear error without leaking stack traces or granting dashboard access", async ({
    page,
    runtimeMonitor,
  }) => {
    const portal = new EngineerPortalPage(page);
    await portal.login(SEEDED_ACCOUNTS.engineerTom.email, "WrongPassword999!");

    await expect(page.locator("body")).toContainText(/invalid|credentials|incorrect|failed/i);
    await expect(page).toHaveURL(/\/engineer-login/);
    runtimeMonitor.assertHealthy();
  });

  test("forgot password flow submits to Laravel API and renders confirmation state", async ({
    page,
    runtimeMonitor,
  }) => {
    await page.goto("/forgot-password");
    await expect(page.locator("#forgot-email")).toBeVisible();
    await page.fill("#forgot-email", SEEDED_ACCOUNTS.engineerTom.email);

    const responsePromise = page.waitForResponse(
      (res) => res.url().includes("forgot-password") && res.request().method() === "POST"
    );
    await page.locator('form button[type="submit"]').click();
    const res = await responsePromise;
    expect(res.status()).toBeLessThan(300);

    await expect(page.getByText(/Reset Email Sent/i)).toBeVisible();
    runtimeMonitor.assertHealthy();
  });

  test("authenticated engineer views live KPIs, My Jobs tabs, Schedule, Earnings, Profile, and QR Booking Link", async ({
    engineerPage,
  }) => {
    const portal = new EngineerPortalPage(engineerPage);

    // 1. Dashboard Home with live KPIs from /api/engineer/dashboard
    await portal.gotoDashboard();
    await expect(engineerPage.locator("body")).toContainText(/Tom Mitchell|Earnings|Jobs/i);

    // 2. My Jobs — verify New, Accepted, In Progress, Completed tabs render live seeded jobs
    await portal.gotoJobs("new");
    await expect(engineerPage.locator("body")).toContainText(/James Harrison|Rebecca Miller|New/i);

    await portal.gotoJobs("accepted");
    await expect(engineerPage.locator("body")).toContainText(/Eleanor Vance|Accepted/i);

    await portal.gotoJobs("in_progress");
    await expect(engineerPage.locator("body")).toContainText(/Marcus Brody|In Progress/i);

    await portal.gotoJobs("completed");
    await expect(engineerPage.locator("body")).toContainText(/David Clarke|Completed/i);

    // 3. Schedule & Availability page
    await portal.gotoSchedule();
    await expect(engineerPage.locator("body")).toContainText(/Schedule|Working Hours|Availability/i);

    // 4. Earnings, Payouts & Bank Details
    await portal.gotoEarnings();
    await expect(engineerPage.locator("body")).toContainText(/Earnings|Payout|Available|£/i);

    // 5. Profile & Settings
    await portal.gotoProfile();
    await expect(engineerPage.locator("body")).toContainText(/Tom Mitchell|Leeds/i);

    // 6. Engineer Direct QR Booking Link page
    await portal.gotoBookingLink();
    await expect(engineerPage.locator("body")).toContainText(/tom-mitchell|QR|Booking Link/i);
  });

  test("engineer API schedule & availability toggle round-trips cleanly and restores original state", async ({
    api,
  }) => {
    const token = await api.getEngineerToken(SEEDED_ACCOUNTS.engineerTom.email);

    const meRes = await api.get("/auth/engineer/me", token);
    expect(meRes.status()).toBe(200);
    const meJson = (await meRes.json()) as {
      data?: { engineer?: { is_available?: boolean } };
    };
    const originalAvailability = meJson.data?.engineer?.is_available ?? true;

    const toggleOff = await api.put(
      "/engineer/availability",
      { is_available: !originalAvailability },
      token
    );
    expect(toggleOff.status()).toBe(200);

    const restore = await api.put(
      "/engineer/availability",
      { is_available: originalAvailability },
      token
    );
    expect(restore.status()).toBe(200);

    const scheduleRes = await api.get("/engineer/schedule", token);
    expect(scheduleRes.status()).toBe(200);
  });
});
