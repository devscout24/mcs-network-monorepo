import { chromium, request as playwrightRequest, expect } from "@playwright/test";
import { mkdirSync, writeFileSync } from "node:fs";
import { resolve } from "node:path";
import { E2E_URLS, SEEDED_ACCOUNTS } from "./test-data";

export const AUTH_DIR = resolve(import.meta.dirname, "../../.auth");
export const TOKENS_FILE = resolve(AUTH_DIR, "tokens.json");
export const ENGINEER_STATE_FILE = resolve(AUTH_DIR, "engineer.json");
export const ADMIN_STATE_FILE = resolve(AUTH_DIR, "admin.json");

export interface CachedTokens {
  admin: string;
  engineers: Record<string, string>;
}

async function loginApi(
  apiCtx: Awaited<ReturnType<typeof playwrightRequest.newContext>>,
  path: string,
  email: string,
  password: string
): Promise<string> {
  const res = await apiCtx.post(`${E2E_URLS.api}${path}`, {
    data: { email, password },
    headers: { Accept: "application/json", "Content-Type": "application/json" },
  });
  expect(res.status(), `Global setup login ${path} (${email}) failed: ${await res.text()}`).toBe(200);
  const body = (await res.json()) as { data?: { token?: string }; token?: string };
  const token = body.data?.token || body.token;
  expect(token, `No token returned from ${path}`).toBeTruthy();
  return token!;
}

export default async function globalSetup(): Promise<void> {
  mkdirSync(AUTH_DIR, { recursive: true });

  // 1. Obtain real Sanctum tokens ONCE for the entire test run
  const apiCtx = await playwrightRequest.newContext();
  const adminToken = await loginApi(
    apiCtx,
    "/auth/admin/login",
    SEEDED_ACCOUNTS.admin.email,
    SEEDED_ACCOUNTS.admin.password
  );
  const tomToken = await loginApi(
    apiCtx,
    "/auth/engineer/login",
    SEEDED_ACCOUNTS.engineerTom.email,
    SEEDED_ACCOUNTS.engineerTom.password
  );
  const daveToken = await loginApi(
    apiCtx,
    "/auth/engineer/login",
    SEEDED_ACCOUNTS.engineerDave.email,
    SEEDED_ACCOUNTS.engineerDave.password
  );
  await apiCtx.dispose();

  const tokens: CachedTokens = {
    admin: adminToken,
    engineers: {
      [SEEDED_ACCOUNTS.engineerTom.email]: tomToken,
      [SEEDED_ACCOUNTS.engineerDave.email]: daveToken,
    },
  };
  writeFileSync(TOKENS_FILE, JSON.stringify(tokens, null, 2));

  // 2. Authenticate real browser sessions ONCE and save Playwright storageState
  const browser = await chromium.launch({
    channel: process.env.PLAYWRIGHT_USE_BUNDLED === "true" ? undefined : "chrome",
  });

  try {
    // Engineer browser login via real /engineer-login UI
    const engCtx = await browser.newContext({
      baseURL: E2E_URLS.web,
      viewport: { width: 1440, height: 900 },
      locale: "en-GB",
    });
    const engPage = await engCtx.newPage();
    await engPage.goto("/engineer-login");
    await engPage.fill("#login-email", SEEDED_ACCOUNTS.engineerTom.email);
    await engPage.fill("#login-password", SEEDED_ACCOUNTS.engineerTom.password);
    await Promise.all([
      engPage.waitForURL(/\/dashboard/, { timeout: 25_000 }),
      engPage.getByRole("button", { name: /log in|sign in/i }).click(),
    ]);
    await engPage.waitForLoadState("networkidle");
    await engCtx.storageState({ path: ENGINEER_STATE_FILE });
    await engCtx.close();

    // Super Admin browser login via real /admin/login Blade UI
    const adminCtx = await browser.newContext({
      baseURL: E2E_URLS.apiOrigin,
      viewport: { width: 1440, height: 900 },
      locale: "en-GB",
    });
    const adminPage = await adminCtx.newPage();
    await adminPage.goto(`${E2E_URLS.admin}/login`);
    await adminPage.fill("#email", SEEDED_ACCOUNTS.admin.email);
    await adminPage.fill("#password", SEEDED_ACCOUNTS.admin.password);
    await Promise.all([
      adminPage.waitForURL(/\/admin(\/overview)?\/?$/, { timeout: 25_000 }),
      adminPage.getByRole("button", { name: /Enter Control Center/i }).click(),
    ]);
    await adminPage.waitForLoadState("domcontentloaded");
    await adminCtx.storageState({ path: ADMIN_STATE_FILE });
    await adminCtx.close();
  } finally {
    await browser.close();
  }
}
