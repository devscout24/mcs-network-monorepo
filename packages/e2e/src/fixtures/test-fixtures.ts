import { test as base, expect, type Page } from "@playwright/test";
import { McsApiClient } from "../helpers/api-client";
import { attachRuntimeMonitor, type RuntimeMonitor } from "../helpers/assertions";
import { E2E_URLS } from "./test-data";
import { ADMIN_STATE_FILE, ENGINEER_STATE_FILE } from "./global-setup";

export interface McsFixtures {
  api: McsApiClient;
  runtimeMonitor: RuntimeMonitor;
  engineerPage: Page;
  adminPage: Page;
}

export const test = base.extend<McsFixtures>({
  api: async ({ request }, use) => {
    const client = new McsApiClient(request);
    await use(client);
  },

  runtimeMonitor: async ({ page }, use) => {
    const monitor = attachRuntimeMonitor(page);
    await use(monitor);
    monitor.assertHealthy();
  },

  engineerPage: async ({ browser }, use) => {
    const context = await browser.newContext({
      baseURL: E2E_URLS.web,
      storageState: ENGINEER_STATE_FILE,
      viewport: { width: 1440, height: 900 },
      locale: "en-GB",
    });
    const page = await context.newPage();
    const monitor = attachRuntimeMonitor(page);

    await use(page);
    monitor.assertHealthy();
    await context.close();
  },

  adminPage: async ({ browser }, use) => {
    const context = await browser.newContext({
      baseURL: E2E_URLS.apiOrigin,
      storageState: ADMIN_STATE_FILE,
      viewport: { width: 1440, height: 900 },
      locale: "en-GB",
    });
    const page = await context.newPage();
    const monitor = attachRuntimeMonitor(page);

    await use(page);
    monitor.assertHealthy();
    await context.close();
  },
});

export { expect };
