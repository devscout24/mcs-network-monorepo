import type { Page } from "@playwright/test";
import { expect } from "@playwright/test";

export interface RuntimeMonitor {
  pageErrors: string[];
  consoleErrors: string[];
  serverErrors: Array<{ url: string; status: number }>;
  allowExpectedServerErrors: boolean;
  reset: () => void;
  assertHealthy: () => void;
}

const IGNORABLE_CONSOLE_PATTERNS = [
  /Failed to load resource: the server responded with a status of 4\d\d/i,
  /Download the React DevTools/i,
  /next-router-prefetch/i,
  /hydration/i,
];

export function attachRuntimeMonitor(page: Page): RuntimeMonitor {
  const monitor: RuntimeMonitor = {
    pageErrors: [],
    consoleErrors: [],
    serverErrors: [],
    allowExpectedServerErrors: false,
    reset() {
      this.pageErrors = [];
      this.consoleErrors = [];
      this.serverErrors = [];
    },
    assertHealthy() {
      expect(
        this.pageErrors,
        `Uncaught browser page errors:\n${this.pageErrors.join("\n")}`
      ).toEqual([]);

      if (!this.allowExpectedServerErrors) {
        expect(
          this.serverErrors,
          `Unexpected HTTP 5xx server responses:\n${this.serverErrors
            .map((e) => `${e.status} ${e.url}`)
            .join("\n")}`
        ).toEqual([]);
      }

      const unexpectedConsoleErrors = this.consoleErrors.filter(
        (msg) => !IGNORABLE_CONSOLE_PATTERNS.some((pattern) => pattern.test(msg))
      );
      expect(
        unexpectedConsoleErrors,
        `Unexpected browser console.error messages:\n${unexpectedConsoleErrors.join("\n")}`
      ).toEqual([]);
    },
  };

  page.on("pageerror", (error) => {
    monitor.pageErrors.push(error.message || String(error));
  });

  page.on("console", (msg) => {
    if (msg.type() === "error") {
      monitor.consoleErrors.push(msg.text());
    }
  });

  page.on("response", (response) => {
    const status = response.status();
    if (status >= 500) {
      monitor.serverErrors.push({ url: response.url(), status });
    }
  });

  return monitor;
}

export async function assertNoHorizontalOverflow(page: Page): Promise<void> {
  const metrics = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    clientWidth: document.documentElement.clientWidth,
  }));
  expect(
    metrics.scrollWidth,
    `Horizontal layout overflow detected: scrollWidth=${metrics.scrollWidth} > clientWidth=${metrics.clientWidth}`
  ).toBeLessThanOrEqual(metrics.clientWidth + 2);
}

export async function assertNoBrokenVisibleImages(page: Page): Promise<void> {
  const brokenImages = await page.evaluate(() => {
    const imgs = Array.from(document.querySelectorAll("img"));
    return imgs
      .filter((img) => {
        const rect = img.getBoundingClientRect();
        const style = window.getComputedStyle(img);
        return (
          style.display !== "none" &&
          style.visibility !== "hidden" &&
          rect.width > 0 &&
          rect.height > 0 &&
          img.complete &&
          img.naturalWidth === 0
        );
      })
      .map((img) => img.getAttribute("src") || img.alt || "unknown-img");
  });

  expect(
    brokenImages,
    `Broken visible images detected: ${brokenImages.join(", ")}`
  ).toEqual([]);
}

export async function assertSeoAndStructuredData(
  page: Page,
  titlePattern: RegExp,
  requireJsonLd = false
): Promise<void> {
  await expect(page).toHaveTitle(titlePattern);

  const metaDescription = await page
    .locator('meta[name="description"]')
    .first()
    .getAttribute("content");
  expect(metaDescription && metaDescription.trim().length > 10).toBeTruthy();

  if (requireJsonLd) {
    const scripts = await page
      .locator('script[type="application/ld+json"]')
      .allTextContents();
    expect(scripts.length, "Expected at least one JSON-LD schema script").toBeGreaterThan(0);
    for (const raw of scripts) {
      expect(() => JSON.parse(raw)).not.toThrow();
    }
  }
}
