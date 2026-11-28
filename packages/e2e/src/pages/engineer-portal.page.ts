import type { Page } from "@playwright/test";
import { expect } from "@playwright/test";

export class EngineerPortalPage {
  constructor(private readonly page: Page) {}

  async login(email: string, password: string): Promise<void> {
    await this.page.goto("/engineer-login");
    await this.page.fill("#login-email", email);
    await this.page.fill("#login-password", password);
    await this.page.getByRole("button", { name: /log in|sign in/i }).click();
  }

  async gotoDashboard(): Promise<void> {
    await this.page.goto("/dashboard");
    await this.page.waitForLoadState("networkidle");
    await expect(this.page).toHaveURL(/\/dashboard/);
  }

  async gotoJobs(tab?: "new" | "accepted" | "in_progress" | "completed"): Promise<void> {
    const query = tab ? `?tab=${tab}` : "";
    await this.page.goto(`/dashboard/jobs${query}`);
    await this.page.waitForLoadState("networkidle");
    await expect(this.page).toHaveURL(/\/dashboard\/jobs/);
  }

  async gotoJobDetail(jobId: number | string): Promise<void> {
    await this.page.goto(`/dashboard/jobs/${jobId}`);
    await this.page.waitForLoadState("networkidle");
  }

  async gotoJobInspection(jobId: number | string): Promise<void> {
    await this.page.goto(`/dashboard/jobs/${jobId}/inspection`);
    await this.page.waitForLoadState("networkidle");
  }

  async gotoJobRepairQuote(jobId: number | string): Promise<void> {
    await this.page.goto(`/dashboard/jobs/${jobId}/repair-quote`);
    await this.page.waitForLoadState("networkidle");
  }

  async gotoSchedule(): Promise<void> {
    await this.page.goto("/dashboard/schedule");
    await this.page.waitForLoadState("networkidle");
  }

  async gotoEarnings(): Promise<void> {
    await this.page.goto("/dashboard/earnings");
    await this.page.waitForLoadState("networkidle");
  }

  async gotoProfile(): Promise<void> {
    await this.page.goto("/dashboard/profile");
    await this.page.waitForLoadState("networkidle");
  }

  async gotoBookingLink(): Promise<void> {
    await this.page.goto("/dashboard/booking-link");
    await this.page.waitForLoadState("networkidle");
  }
}
