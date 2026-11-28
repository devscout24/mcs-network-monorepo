import { test, expect } from "../src/fixtures/test-fixtures";
import { E2E_URLS, SEEDED_ACCOUNTS } from "../src/fixtures/test-data";
import { AdminPortalPage } from "../src/pages/admin-portal.page";

test.describe("Super Admin Portal (Blade Suite, Dual-Theme, Operations & Swagger)", () => {
  test("invalid admin credentials are rejected without granting access", async ({
    page,
    runtimeMonitor,
  }) => {
    const admin = new AdminPortalPage(page);
    await admin.login(SEEDED_ACCOUNTS.admin.email, "WrongAdminPass!");

    await expect(page).toHaveURL(/\/admin\/login/);
    await expect(page.locator("body")).toContainText(/invalid|credentials|match|error/i);
    runtimeMonitor.assertHealthy();
  });

  test("dual-theme toggle (Obsidian Dark <-> Figma Light) persists across page reloads", async ({
    adminPage,
  }) => {
    const admin = new AdminPortalPage(adminPage);
    await admin.gotoSection("/");

    const nextTheme = await admin.toggleTheme();
    await adminPage.reload();
    await adminPage.waitForLoadState("domcontentloaded");

    const persistedTheme = await adminPage.evaluate(() => localStorage.getItem("admin_theme"));
    expect(persistedTheme).toBe(nextTheme);

    // Toggle back to restore original preference
    await admin.toggleTheme();
  });

  test("all 15 Super Admin operations & CMS modules render HTTP 200 with live MySQL data", async ({
    adminPage,
  }) => {
    const admin = new AdminPortalPage(adminPage);

    const sections: Array<{ path: string; expectedText: RegExp }> = [
      { path: "/", expectedText: /Overview|Revenue|Bookings|Dashboard/i },
      { path: "/bookings", expectedText: /Booking|MCS-2026|Customer/i },
      { path: "/engineers", expectedText: /Tom Mitchell|Dave Miller|Engineer/i },
      { path: "/applications", expectedText: /Application|Candidate|Onboarding/i },
      { path: "/services", expectedText: /Habitation|Gas Safety|Service/i },
      { path: "/jobs", expectedText: /Job|Completed|In Progress|Inspection/i },
      { path: "/reviews", expectedText: /Review|Rating|Published/i },
      { path: "/payouts", expectedText: /Payout|WD-2026|Withdraw/i },
      { path: "/news", expectedText: /News|Article|South West/i },
      { path: "/news/create", expectedText: /Create|Article|Title/i },
      { path: "/inquiries", expectedText: /Inquir|Contact|Message/i },
      { path: "/subscribers", expectedText: /Subscriber|Newsletter|Export/i },
      { path: "/settings", expectedText: /Setting|Stripe|Mail|Commission/i },
      { path: "/users", expectedText: /Admin|admin@mcsnetwork\.co\.uk|User/i },
      { path: "/content", expectedText: /Content|Page|Homepage|CMS/i },
    ];

    for (const section of sections) {
      await admin.gotoSection(section.path);
      await expect(
        adminPage.locator("body"),
        `Admin module ${section.path} missing expected content`
      ).toContainText(section.expectedText);
    }

    // Verify CSV subscriber export works under authenticated admin session
    const exportRes = await adminPage.request.get(`${E2E_URLS.admin}/subscribers/export`);
    expect(exportRes.status()).toBe(200);
    expect(exportRes.headers()["content-type"]).toMatch(/csv|text\/plain|octet-stream/i);
  });

  test("interactive Swagger UI (/docs) and OpenAPI 3.0 spec (/api/docs.json) are live and valid", async ({
    page,
    request,
    runtimeMonitor,
  }) => {
    const specRes = await request.get(`${E2E_URLS.api}/docs.json`);
    expect(specRes.status()).toBe(200);
    const spec = (await specRes.json()) as { openapi?: string; paths?: Record<string, unknown> };
    expect(spec.openapi).toMatch(/^3\./);
    expect(Object.keys(spec.paths || {}).length).toBeGreaterThan(20);

    const docsRes = await page.goto(`${E2E_URLS.apiOrigin}/docs`);
    expect(docsRes?.status()).toBe(200);
    await expect(page.locator("body")).toContainText(/Swagger|MCS Network|API/i);
    runtimeMonitor.assertHealthy();
  });
});
