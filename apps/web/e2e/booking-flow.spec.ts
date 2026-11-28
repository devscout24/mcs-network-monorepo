import { test, expect } from "@playwright/test";

test.describe("Guest Booking Wizard Funnel", () => {
  test("completes steps 1 through 6 without requiring customer registration or login", async ({ page }) => {
    // 1. Visit booking page
    await page.goto("/booking");
    await expect(page).toHaveTitle(/MCS Network|Book/i);

    // Assert Guest Checkout principle: No customer registration or login prompts exist
    await expect(page.locator("text=Create Account")).toHaveCount(0);
    await expect(page.locator("text=Log In to Book")).toHaveCount(0);

    // Step 1: Select Service (1 service is selected by default, verify and continue)
    const habitationCheck = page.locator("text=Habitation Check").first();
    await expect(habitationCheck).toBeVisible();

    // Click sticky Continue button to proceed to Step 2
    const step1Continue = page.getByRole("button", { name: "Continue" });
    await expect(step1Continue).toBeVisible();
    await step1Continue.click();

    // Step 2: Postcode & Address Coverage
    await expect(page.locator("#addressLine1")).toBeVisible();
    await page.fill("#addressLine1", "10 Downing Street");
    await page.fill("#townCity", "London");
    await page.fill("#postcode", "SW1A 2AA");

    const step2Continue = page.getByRole("button", { name: "Continue" });
    await expect(step2Continue).toBeEnabled({ timeout: 10000 });
    await step2Continue.click();

    // Step 3: Date & Slot Selection
    await expect(page.getByRole("heading", { name: "Choose a date" })).toBeVisible();
    // Select first date option
    const dateBtn = page.locator("button:has-text('21'), button:has-text('22'), button:has-text('THU'), button:has-text('FRI')").first();
    await dateBtn.click();

    // Select Morning time slot
    const timeSlotBtn = page.locator("button:has-text('Morning')").first();
    await timeSlotBtn.click();

    const step3Continue = page.getByRole("button", { name: "Continue" });
    await expect(step3Continue).toBeEnabled({ timeout: 5000 });
    await step3Continue.click();

    // Step 4: Vehicle Information
    await expect(page.locator("#makeModel")).toBeVisible();
    await page.fill("#makeModel", "Swift Bolero 684");
    await page.fill("#registration", "AB12 CDE");

    const step4Continue = page.getByRole("button", { name: "Continue" });
    await expect(step4Continue).toBeEnabled();
    await step4Continue.click();

    // Step 5: Customer Details
    await expect(page.locator("#fullName")).toBeVisible();
    await page.fill("#fullName", "Sarah Connor");
    await page.fill("#email", "sarah@example.com");
    await page.fill("#phone", "07700900000");

    const step5Continue = page.getByRole("button", { name: "Continue" });
    await expect(step5Continue).toBeEnabled();
    await step5Continue.click();

    // Step 6: Review & Pre-Authorization
    await expect(page.getByRole("button", { name: /Authorize Booking with Stripe/i })).toBeVisible();
    await expect(page.locator("text=pre-authorization").first()).toBeVisible();
  });
});
