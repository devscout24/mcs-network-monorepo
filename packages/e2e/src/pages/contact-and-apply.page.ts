import type { Page } from "@playwright/test";
import { expect } from "@playwright/test";

export class ContactAndApplyPage {
  constructor(private readonly page: Page) {}

  async submitContactInquiry(payload: {
    fullName: string;
    email: string;
    phone?: string;
    message: string;
  }): Promise<void> {
    await this.page.goto("/contact");
    await expect(this.page.locator("#fullName")).toBeVisible();
    await this.page.fill("#fullName", payload.fullName);
    await this.page.fill("#email", payload.email);
    if (payload.phone) {
      await this.page.fill("#phone", payload.phone);
    }
    await this.page.fill("#message", payload.message);

    const responsePromise = this.page.waitForResponse(
      (res) => res.url().includes("/api/contact") && res.request().method() === "POST"
    );
    await this.page.getByRole("button", { name: /Send Message/i }).click();
    const res = await responsePromise;
    expect(res.status()).toBeLessThan(300);
    await expect(this.page.getByText(/Message Sent!/i)).toBeVisible();
  }

  async subscribeNewsletterFromNewsPage(email: string): Promise<void> {
    await this.page.goto("/news");
    const emailInput = this.page.locator('form input[type="email"]').first();
    await expect(emailInput).toBeVisible();
    await emailInput.fill(email);

    const responsePromise = this.page.waitForResponse(
      (res) =>
        res.url().includes("/api/newsletter/subscribe") && res.request().method() === "POST"
    );
    await this.page.locator('form button[type="submit"]').first().click();
    const res = await responsePromise;
    expect(res.status()).toBeLessThan(300);
    await expect(this.page.getByText(/subscribed|thank you/i).first()).toBeVisible();
  }

  async submitEngineerApplication(payload: {
    fullName: string;
    email: string;
    phone: string;
    postcode: string;
  }): Promise<void> {
    await this.page.goto("/engineer-application");
    await expect(this.page.locator("#fullName")).toBeVisible();
    await this.page.fill("#fullName", payload.fullName);
    await this.page.fill("#email", payload.email);
    await this.page.fill("#phone", payload.phone);
    await this.page.fill("#location", payload.postcode);

    const responsePromise = this.page.waitForResponse(
      (res) =>
        res.url().includes("/api/engineers/apply") && res.request().method() === "POST"
    );
    await this.page.locator('form button[type="submit"]').click();
    const res = await responsePromise;
    expect(res.status()).toBeLessThan(300);
    await expect(this.page).toHaveURL(/\/engineer-application\/confirmation/);
  }
}
