import type { Page } from "@playwright/test";
import { expect } from "@playwright/test";
import { E2E_URLS } from "../fixtures/test-data";

export class AdminPortalPage {
  constructor(private readonly page: Page) {}

  async gotoLogin(): Promise<void> {
    await this.page.goto(`${E2E_URLS.admin}/login`);
    await expect(this.page.getByRole("heading", { name: /Super Admin Portal/i })).toBeVisible();
  }

  async login(email: string, password: string): Promise<void> {
    await this.gotoLogin();
    await this.page.fill("#email", email);
    await this.page.fill("#password", password);
    await this.page.getByRole("button", { name: /Enter Control Center/i }).click();
  }

  async gotoSection(path: string): Promise<void> {
    const clean = path.startsWith("/") ? path : `/${path}`;
    const response = await this.page.goto(`${E2E_URLS.admin}${clean}`);
    expect(response?.status(), `Admin section ${clean} returned non-200`).toBe(200);
  }

  async toggleTheme(): Promise<string> {
    const toggleBtn = this.page.locator('button[onclick="toggleAdminTheme()"]').first();
    await expect(toggleBtn).toBeVisible();
    await toggleBtn.click();
    return this.page.evaluate(() => localStorage.getItem("admin_theme") || "dark");
  }
}
