import { test, expect } from "../src/fixtures/test-fixtures";

test.describe("Verified Customer Reviews & Admin Moderation", () => {
  test("public /reviews page renders verified testimonials and live aggregate ratings from Laravel", async ({
    page,
    api,
    runtimeMonitor,
  }) => {
    const apiRes = await api.get("/reviews");
    expect(apiRes.status()).toBe(200);
    const apiJson = (await apiRes.json()) as {
      data?: Array<{ comment?: string }>;
      stats?: { total_reviews?: number; average_rating?: number };
    };
    expect(apiJson.data && apiJson.data.length).toBeGreaterThan(0);
    expect(apiJson.stats?.total_reviews).toBeGreaterThan(0);

    const res = await page.goto("/reviews");
    expect(res?.status()).toBe(200);
    await page.waitForLoadState("networkidle");

    await expect(page.locator("body")).toContainText(/Review|Customer|Star|5/i);
    runtimeMonitor.assertHealthy();
  });

  test("public /review submission page renders 5-star rating UI and token verification input", async ({
    page,
    runtimeMonitor,
  }) => {
    const res = await page.goto("/review");
    expect(res?.status()).toBe(200);
    await page.waitForLoadState("networkidle");

    await expect(page.locator("#review-token")).toBeVisible();
    await expect(page.getByText(/5 of 5 Stars/i)).toBeVisible();
    runtimeMonitor.assertHealthy();
  });

  test("admin toggles review publish status and public /api/reviews immediately reflects moderation state", async ({
    api,
  }) => {
    const adminToken = await api.getAdminToken();
    const reviews = await api.listAdminReviews();
    const publishedReview = reviews.find((r) => r.is_published);
    expect(publishedReview, "Expected at least one seeded published review").toBeTruthy();

    // Unpublish
    const unpubRes = await api.post(
      `/admin/reviews/${publishedReview!.id}/toggle-publish`,
      {},
      adminToken
    );
    expect(unpubRes.status()).toBe(200);

    const afterUnpub = await api.get("/reviews?per_page=50");
    const afterUnpubJson = (await afterUnpub.json()) as {
      data?: Array<{ id: number }>;
    };
    expect(afterUnpubJson.data?.some((r) => r.id === publishedReview!.id)).toBe(false);

    // Restore back to published so seeded state stays clean
    const repubRes = await api.post(
      `/admin/reviews/${publishedReview!.id}/toggle-publish`,
      {},
      adminToken
    );
    expect(repubRes.status()).toBe(200);

    const afterRepub = await api.get("/reviews?per_page=50");
    const afterRepubJson = (await afterRepub.json()) as {
      data?: Array<{ id: number }>;
    };
    expect(afterRepubJson.data?.some((r) => r.id === publishedReview!.id)).toBe(true);
  });
});
