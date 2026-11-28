import type { Page } from "@playwright/test";
import { expect } from "@playwright/test";
import { UK_TEST_LOCATIONS } from "../fixtures/test-data";

export class BookingWizardPage {
  constructor(private readonly page: Page) {}

  async goto(query = ""): Promise<void> {
    await this.page.goto(`/booking${query}`);
    await expect(this.page).toHaveTitle(/MCS Network|Book/i);
    await this.page.waitForLoadState("networkidle");
  }

  async gotoEngineerQrLink(engineerSlug: string): Promise<void> {
    await this.page.goto(`/book/${engineerSlug}`);
    await expect(this.page).toHaveURL(new RegExp(`/booking\\?.*qr=${engineerSlug}`));
  }

  async addServiceByTitle(titlePattern: RegExp): Promise<void> {
    const heading = this.page.locator("h2", { hasText: titlePattern }).first();
    await expect(heading).toBeVisible();
    // Walk up to the service card row and click its "+ Add" button (if not already "Added")
    const card = heading.locator("xpath=ancestor::div[contains(@class,'rounded-2xl')][1]");
    const addBtn = card.getByRole("button", { name: /\+ Add|Added/i }).first();
    await expect(addBtn).toBeVisible();
    const label = (await addBtn.textContent())?.trim() || "";
    if (!/Added/i.test(label)) {
      await addBtn.click();
    }
  }

  async clickContinue(): Promise<void> {
    const continueBtn = this.page.getByRole("button", { name: /^Continue(\b|$)/i }).first();
    await expect(continueBtn).toBeEnabled({ timeout: 15_000 });
    await continueBtn.click();
  }

  async fillLocation(loc = UK_TEST_LOCATIONS.leedsCovered): Promise<void> {
    await expect(this.page.locator("#addressLine1")).toBeVisible();
    await this.page.fill("#addressLine1", loc.addressLine1);
    await this.page.fill("#townCity", loc.townCity);
    await this.page.fill("#postcode", loc.postcode);

    // Wait for real debounced POST /api/booking/check-availability to finish
    await this.page
      .waitForResponse(
        (res) =>
          res.url().includes("check-availability") && res.request().method() === "POST",
        { timeout: 10_000 }
      )
      .catch(() => undefined);
  }

  async selectFirstAvailableDateAndSlot(): Promise<void> {
    await expect(this.page.getByRole("heading", { name: /Choose a date/i })).toBeVisible();

    const dateBtn = this.page.locator('button[aria-label^="Select date "]').first();
    await expect(dateBtn).toBeVisible({ timeout: 10_000 });
    await dateBtn.click();

    const slotBtn = this.page.locator('button[aria-label*="time slot"]').first();
    await expect(slotBtn).toBeVisible({ timeout: 10_000 });
    await slotBtn.click();
  }

  async fillVehicleDetails(options: {
    vehicleType?: "Motorhome" | "Caravan" | "Campervan";
    makeModel: string;
    registration?: string;
    notes?: string;
  }): Promise<void> {
    await expect(this.page.locator("#makeModel")).toBeVisible();
    if (options.vehicleType) {
      const typeBtn = this.page.getByRole("button", {
        name: new RegExp(`^${options.vehicleType}$`, "i"),
      });
      if (await typeBtn.isVisible().catch(() => false)) {
        await typeBtn.click();
      }
    }
    await this.page.fill("#makeModel", options.makeModel);
    if (options.registration !== undefined) {
      await this.page.fill("#registration", options.registration);
    }
    if (options.notes) {
      const notesField = this.page.locator("#notes, #vehicleNotes").first();
      if (await notesField.isVisible().catch(() => false)) {
        await notesField.fill(options.notes);
      }
    }
  }

  async fillCustomerDetails(customer: {
    fullName: string;
    email: string;
    phone: string;
  }): Promise<void> {
    await expect(this.page.locator("#fullName")).toBeVisible();
    await this.page.fill("#fullName", customer.fullName);
    await this.page.fill("#email", customer.email);
    await this.page.fill("#phone", customer.phone);
  }
}
