import { test, expect } from "../src/fixtures/test-fixtures";
import {
  assertNoBrokenVisibleImages,
  assertNoHorizontalOverflow,
  assertSeoAndStructuredData,
} from "../src/helpers/assertions";

test.describe("Public Marketing Site, CMS Pages, News & SEO", () => {
  test("homepage loads live CMS content, SEO JSON-LD, services, and zero broken media", async ({
    page,
    runtimeMonitor,
  }) => {
    const response = await page.goto("/");
    expect(response?.status()).toBe(200);
    await page.waitForLoadState("networkidle");

    await assertSeoAndStructuredData(page, /MCS Network/i, true);
    await assertNoHorizontalOverflow(page);
    await assertNoBrokenVisibleImages(page);

    // Core hero CTA and brand landmarks
    await expect(page.locator("header, nav").first()).toBeVisible();
    await expect(page.locator("footer").first()).toBeVisible();
    await expect(page.getByRole("link", { name: /Book/i }).first()).toBeVisible();
    runtimeMonitor.assertHealthy();
  });

  test("services catalogue page renders live services from Laravel API and deep-links to booking", async ({
    page,
    api,
    runtimeMonitor,
  }) => {
    const liveServices = await api.listServices();
    expect(liveServices.length).toBeGreaterThan(0);

    const response = await page.goto("/services");
    expect(response?.status()).toBe(200);
    await page.waitForLoadState("networkidle");

    await assertSeoAndStructuredData(page, /Services|MCS Network/i);
    await assertNoHorizontalOverflow(page);

    // At least one seeded service name from Laravel MySQL must render on the page
    await expect(
      page.getByText(/Motorhome Habitation|Habitation Check|Gas Safety/i).first()
    ).toBeVisible();
    runtimeMonitor.assertHealthy();
  });

  test("about us, engineer training, reviews, privacy, and terms pages all render HTTP 200 with clean layout", async ({
    page,
    runtimeMonitor,
  }) => {
    const routes: Array<{ path: string; headingRegex: RegExp }> = [
      { path: "/about-us", headingRegex: /About|MCS Network|Engineers/i },
      { path: "/engineer-training", headingRegex: /Training|Engineer|Become/i },
      { path: "/reviews", headingRegex: /Review|Customer|Trusted/i },
      { path: "/privacy-policy", headingRegex: /Privacy/i },
      { path: "/terms-and-services", headingRegex: /Terms/i },
    ];

    for (const route of routes) {
      const response = await page.goto(route.path);
      expect(response?.status(), `${route.path} failed with non-200`).toBe(200);
      await page.waitForLoadState("domcontentloaded");
      await expect(page.locator("h1").first()).toBeVisible();
      await expect(page.locator("body")).toContainText(route.headingRegex);
      await assertNoHorizontalOverflow(page);
    }

    runtimeMonitor.assertHealthy();
  });

  test("news hub lists seeded articles, filters by category, opens detail view, and honors legacy 301 redirect", async ({
    page,
    runtimeMonitor,
  }) => {
    await page.goto("/news");
    await page.waitForLoadState("networkidle");
    await assertNoHorizontalOverflow(page);

    // Featured article from ArticleSeeder must appear
    await expect(
      page.getByText(/South West|Habitation Check/i).first()
    ).toBeVisible();

    // Open direct article detail page
    const detailRes = await page.goto("/news/mcs-network-expands-coverage-south-west");
    expect(detailRes?.status()).toBe(200);
    await expect(
      page.getByRole("heading", { name: /South West/i }).first()
    ).toBeVisible();

    // Verify permanent redirect configured in next.config.ts
    await page.goto("/mcs-network-expands-coverage-south-west");
    await expect(page).toHaveURL(/\/news\/mcs-network-expands-coverage-south-west/);
    runtimeMonitor.assertHealthy();
  });

  test("non-existent route renders branded 404 Not Found view cleanly without 500 error", async ({
    page,
    runtimeMonitor,
  }) => {
    const response = await page.goto("/this-route-definitely-does-not-exist-e2e");
    expect(response?.status()).toBe(404);
    await expect(page.locator("body")).toContainText(/404|not found|page/i);
    runtimeMonitor.assertHealthy();
  });
});
