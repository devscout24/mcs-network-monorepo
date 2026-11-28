import { test, expect } from "../src/fixtures/test-fixtures";
import { E2E_URLS, SEEDED_ACCOUNTS } from "../src/fixtures/test-data";

test.describe("Fullstack API Contracts, RBAC Security & ISR Revalidation", () => {
  test("health check endpoints report healthy Laravel 12 status", async ({ api }) => {
    for (const path of ["/health", "/health-check"]) {
      const res = await api.get(path);
      expect(res.status()).toBe(200);
      const body = (await res.json()) as { success?: boolean; app?: string };
      expect(body.success).toBe(true);
      expect(body.app).toBeTruthy();
    }
  });

  test("all public catalog, news, CMS content, repeater, and engineer profile endpoints return HTTP 200", async ({
    api,
  }) => {
    const publicEndpoints = [
      "/services",
      "/services/motorhome-habitation-check",
      "/news",
      "/news/categories",
      "/news/featured",
      "/news/mcs-network-expands-coverage-south-west",
      "/reviews",
      "/content/pages",
      "/content/global",
      "/content/pages/home",
      "/content/pages/about",
      "/content/pages/services",
      "/content/pages/contact",
      "/repeaters",
      `/engineers/${SEEDED_ACCOUNTS.engineerTom.slug}`,
    ];

    for (const endpoint of publicEndpoints) {
      const res = await api.get(endpoint);
      expect(res.status(), `Public GET ${endpoint} failed: ${await res.text()}`).toBe(200);
      expect(res.headers()["content-type"]).toContain("application/json");
    }
  });

  test("RBAC strictly isolates unauthenticated, engineer, and admin Sanctum scopes", async ({
    api,
  }) => {
    // 1. Unauthenticated access must return 401 JSON
    const unauthEng = await api.get("/engineer/dashboard");
    expect(unauthEng.status()).toBe(401);
    expect(((await unauthEng.json()) as { success?: boolean }).success).toBe(false);

    const unauthAdmin = await api.get("/admin/overview");
    expect(unauthAdmin.status()).toBe(401);
    expect(((await unauthAdmin.json()) as { success?: boolean }).success).toBe(false);

    // 2. Engineer token must be forbidden (403) on Super Admin routes
    const engToken = await api.getEngineerToken();
    const engOnAdmin = await api.get("/admin/overview", engToken);
    expect(engOnAdmin.status()).toBe(403);

    const engOnAdminBookings = await api.get("/admin/bookings", engToken);
    expect(engOnAdminBookings.status()).toBe(403);

    // 3. Admin token must be forbidden (403) on Engineer routes
    const adminToken = await api.getAdminToken();
    const adminOnEng = await api.get("/engineer/dashboard", adminToken);
    expect(adminOnEng.status()).toBe(403);

    // 4. Each role succeeds on its own authorized endpoints
    expect((await api.get("/engineer/dashboard", engToken)).status()).toBe(200);
    expect((await api.get("/admin/overview", adminToken)).status()).toBe(200);
  });

  test("validation errors return structured 422 JSON, unknown API routes return 404 JSON, and forged Stripe webhooks are rejected", async ({
    api,
  }) => {
    // 422 Validation JSON contract
    const invalidContact = await api.post("/contact", {
      name: "",
      email: "not-an-email",
      message: "",
    });
    expect(invalidContact.status()).toBe(422);
    const valBody = (await invalidContact.json()) as {
      success?: boolean;
      errors?: Record<string, string[]>;
    };
    expect(valBody.success).toBe(false);
    expect(valBody.errors).toBeTruthy();

    // 404 JSON contract
    const notFound = await api.get("/this-api-route-does-not-exist-e2e");
    expect(notFound.status()).toBe(404);
    const nfBody = (await notFound.json()) as { success?: boolean };
    expect(nfBody.success).toBe(false);

    // Stripe Webhook forged signature rejection
    const forgedWebhook = await api.post("/webhooks/stripe", {
      id: "evt_forged_e2e",
      type: "payment_intent.succeeded",
    });
    expect(forgedWebhook.status()).toBeGreaterThanOrEqual(400);
    expect(forgedWebhook.status()).not.toBe(200);
  });

  test("Next.js on-demand ISR /api/revalidate rejects unauthorized callers and accepts valid secret", async ({
    request,
  }) => {
    const unauthorized = await request.post(`${E2E_URLS.web}/api/revalidate`, {
      data: { path: "/" },
      headers: {
        "Content-Type": "application/json",
        "x-revalidate-secret": "wrong-secret-xyz",
      },
    });
    expect([401, 403]).toContain(unauthorized.status());

    const authorized = await request.post(`${E2E_URLS.web}/api/revalidate`, {
      data: { path: "/" },
      headers: {
        "Content-Type": "application/json",
        "x-revalidate-secret": E2E_URLS.revalidateSecret,
      },
    });
    expect(authorized.status(), await authorized.text()).toBe(200);
    const authJson = (await authorized.json()) as { revalidated?: boolean };
    expect(authJson.revalidated).toBe(true);
  });
});
