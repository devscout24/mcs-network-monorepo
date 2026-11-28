import { defineConfig, devices } from "@playwright/test";
import { existsSync } from "node:fs";
import { resolve } from "node:path";

const WEB_URL = process.env.E2E_WEB_URL || "http://localhost:3000";
const API_BASE_URL = process.env.E2E_API_URL || "http://127.0.0.1:8000";
const MONOREPO_ROOT = resolve(import.meta.dirname, "../..");

// Allow using system Chrome/Chromium when Playwright's bundled revision isn't downloaded
function resolveBrowserChannel(): "chrome" | undefined {
  if (process.env.PLAYWRIGHT_USE_BUNDLED === "true") return undefined;
  if (existsSync("/usr/bin/google-chrome-stable") || existsSync("/usr/bin/google-chrome")) {
    return "chrome";
  }
  return undefined;
}

const detectedChannel = resolveBrowserChannel();

export default defineConfig({
  testDir: "./tests",
  outputDir: "./test-results",
  globalSetup: "./src/fixtures/global-setup.ts",
  fullyParallel: false,
  workers: process.env.CI ? 1 : 2,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 1,
  timeout: 60_000,
  expect: {
    timeout: 15_000,
  },

  reporter: process.env.CI
    ? [
        ["github"],
        ["html", { outputFolder: "playwright-report", open: "never" }],
        ["junit", { outputFile: "test-results/junit.xml" }],
        ["json", { outputFile: "test-results/results.json" }],
      ]
    : [
        ["list"],
        ["html", { outputFolder: "playwright-report", open: "never" }],
        ["json", { outputFile: "test-results/results.json" }],
      ],

  use: {
    baseURL: WEB_URL,
    trace: "on-first-retry",
    screenshot: "only-on-failure",
    video: "retain-on-failure",
    actionTimeout: 15_000,
    navigationTimeout: 30_000,
    locale: "en-GB",
    timezoneId: "Europe/London",
  },

  projects: [
    {
      name: "api-contracts",
      testMatch: /09-fullstack-api-contracts-and-security\.spec\.ts/,
      use: {
        baseURL: API_BASE_URL,
      },
    },
    {
      name: "chromium",
      testIgnore: /09-fullstack-api-contracts-and-security\.spec\.ts/,
      use: {
        ...devices["Desktop Chrome"],
        ...(detectedChannel ? { channel: detectedChannel } : {}),
        viewport: { width: 1440, height: 900 },
      },
    },
    {
      name: "mobile-chrome",
      testMatch: /01-public-marketing-and-cms\.spec\.ts|03-guest-booking-wizard\.spec\.ts/,
      use: {
        ...devices["Pixel 7"],
        ...(detectedChannel ? { channel: detectedChannel } : {}),
      },
    },
  ],

  webServer:
    process.env.E2E_SKIP_WEBSERVER === "true"
      ? undefined
      : [
          {
            command: `bash ${resolve(MONOREPO_ROOT, "scripts/native/task-1.sh")}`,
            url: `${API_BASE_URL}/api/health`,
            reuseExistingServer: true,
            timeout: 120_000,
            stdout: "pipe",
            stderr: "pipe",
          },
          {
            command: "bun run --cwd apps/web dev",
            cwd: MONOREPO_ROOT,
            url: WEB_URL,
            reuseExistingServer: true,
            timeout: 120_000,
            stdout: "pipe",
            stderr: "pipe",
          },
        ],
});
