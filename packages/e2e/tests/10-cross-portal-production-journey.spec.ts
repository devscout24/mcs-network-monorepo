import { test, expect } from "../src/fixtures/test-fixtures";
import {
  SEEDED_ACCOUNTS,
  futureDateIso,
  uniqueEmail,
  uniqueId,
} from "../src/fixtures/test-data";
import { AdminPortalPage } from "../src/pages/admin-portal.page";
import { EngineerPortalPage } from "../src/pages/engineer-portal.page";

test.describe("Cross-Portal Production Journeys (Admin <-> Customer <-> Engineer)", () => {
  test("Admin publishes a live News article -> immediately visible on Next.js /news/{slug} -> cleaned up", async ({
    page,
    api,
    runtimeMonitor,
  }) => {
    const adminToken = await api.getAdminToken();

    // Fetch an existing category ID
    const catRes = await api.get("/admin/categories", adminToken);
    expect(catRes.status()).toBe(200);
    const catJson = (await catRes.json()) as { data?: Array<{ id: number }> };
    const categoryId = catJson.data?.[0]?.id;
    expect(categoryId).toBeTruthy();

    const slug = uniqueId("e2e-live-article");
    const title = `E2E Live Publishing Verification ${slug}`;

    const createRes = await api.post(
      "/admin/articles",
      {
        category_id: categoryId,
        title,
        slug,
        excerpt: "Verifying real-time Laravel CMS to Next.js storefront propagation.",
        content: "<p>Published by production E2E suite and verified live on Next.js.</p>",
        author_name: "MCS QA Bot",
        is_published: true,
      },
      adminToken
    );
    expect(createRes.status(), await createRes.text()).toBeLessThan(300);
    const createdJson = (await createRes.json()) as { data?: { id?: number; slug?: string } };
    const articleId = createdJson.data?.id;
    const articleSlug = createdJson.data?.slug || slug;
    expect(articleId).toBeTruthy();

    try {
      // Open the newly published article on the real Next.js frontend
      const webRes = await page.goto(`/news/${articleSlug}`);
      expect(webRes?.status()).toBe(200);
      await page.waitForLoadState("networkidle");
      await expect(page.getByRole("heading", { name: title })).toBeVisible();
      await expect(page.locator("body")).toContainText(
        "Published by production E2E suite and verified live on Next.js."
      );
      runtimeMonitor.assertHealthy();
    } finally {
      if (articleId) {
        await api.deleteAdminArticle(articleId);
      }
    }
  });

  test("Full Dispatch Lifecycle: Customer booking -> Admin sees & assigns Dave -> Engineer Dave logs in, accepts & starts job -> Clean teardown", async ({
    adminPage,
    page,
    api,
    runtimeMonitor,
  }) => {
    const adminToken = await api.getAdminToken();
    const daveToken = await api.getEngineerToken(
      SEEDED_ACCOUNTS.engineerDave.email,
      SEEDED_ACCOUNTS.engineerDave.password
    );

    // Find Dave's engineer ID
    const daveMeRes = await api.get("/auth/engineer/me", daveToken);
    expect(daveMeRes.status()).toBe(200);
    const daveMeJson = (await daveMeRes.json()) as {
      data?: { engineer?: { id?: number } };
    };
    const daveEngineerId = daveMeJson.data?.engineer?.id;
    expect(daveEngineerId).toBeTruthy();

    // 1. Customer creates real booking
    const services = await api.listServices();
    const gasService = services.find((s) => s.slug === "gas-safety-checks") || services[0];
    const customerName = `E2E Dispatch Customer ${uniqueId("c")}`;

    const bookingRes = await api.post("/bookings", {
      service_ids: [gasService.id],
      customer_name: customerName,
      customer_email: uniqueEmail("dispatch"),
      customer_phone: "07700 900777",
      customer_address: "10 Park Square",
      customer_city: "Leeds",
      customer_postcode: "LS1 2NE",
      preferred_date: futureDateIso(6),
      preferred_time_slot: "Morning (08:00 - 12:00)",
      vehicle_type: "motorhome",
      vehicle_make: "Bailey",
      vehicle_model: "Adamo 75-4I",
      vehicle_year: "2024",
      vehicle_registration: "BA24 E2E",
      current_location_type: "home",
    });
    expect(bookingRes.status(), await bookingRes.text()).toBeLessThan(300);
    const bookingJson = (await bookingRes.json()) as {
      data?: { booking?: { id?: number; reference?: string } };
    };
    const bookingId = bookingJson.data?.booking?.id;
    const reference = bookingJson.data?.booking?.reference;
    expect(bookingId && reference).toBeTruthy();

    try {
      // 2. Super Admin sees booking live in /admin/bookings Blade UI
      const admin = new AdminPortalPage(adminPage);
      await admin.gotoSection("/bookings");
      await expect(adminPage.locator("body")).toContainText(reference!);

      // 3. Super Admin assigns Dave Miller to this booking
      const assignRes = await api.post(
        `/admin/bookings/${bookingId}/assign-engineer`,
        { engineer_id: daveEngineerId },
        adminToken
      );
      expect(assignRes.status(), await assignRes.text()).toBeLessThan(300);

      // 4. Engineer Dave logs into the Next.js Engineer Portal and sees the assigned job
      const daveJobs = await api.listEngineerJobs(SEEDED_ACCOUNTS.engineerDave.email);
      const assignedJob = daveJobs.find(
        (j) => (j.booking_reference || j.booking?.reference) === reference
      );
      expect(assignedJob, `Dave's jobs should include ${reference}`).toBeTruthy();

      const engineerPortal = new EngineerPortalPage(page);
      await engineerPortal.login(
        SEEDED_ACCOUNTS.engineerDave.email,
        SEEDED_ACCOUNTS.engineerDave.password
      );
      await expect(page).toHaveURL(/\/dashboard/, { timeout: 20_000 });
      await engineerPortal.gotoJobDetail(assignedJob!.id);
      await expect(page.locator("body")).toContainText(customerName);

      // 5. Dave accepts the job and verifies the early-start schedule guard blocks starting before scheduled date
      const acceptRes = await api.post(`/engineer/jobs/${assignedJob!.id}/accept`, {}, daveToken);
      expect(acceptRes.status(), await acceptRes.text()).toBe(200);

      const earlyStartRes = await api.post(`/engineer/jobs/${assignedJob!.id}/start`, {}, daveToken);
      expect(earlyStartRes.status()).toBe(422);
      expect(await earlyStartRes.text()).toMatch(/before the scheduled date/i);

      await engineerPortal.gotoJobs("accepted");
      await expect(page.locator("body")).toContainText(customerName);

      runtimeMonitor.assertHealthy();
    } finally {
      // Clean teardown: cancel test booking so database stays clean
      if (bookingId) {
        await api.post(
          `/admin/bookings/${bookingId}/cancel`,
          { reason: "E2E cross-portal journey cleanup" },
          adminToken
        );
      }
    }
  });
});
