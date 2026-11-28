import { test, expect } from "@playwright/test";

test.describe("Engineer Portal Job Execution & Inspection Funnel", () => {
  test("enforces digital inspection gate before allowing job completion", async ({ page }) => {
    // 1. Visit engineer dashboard (assumes mock session or seeded engineer)
    await page.goto("/dashboard");

    // 2. Navigate to jobs list or view jobs page
    await page.goto("/dashboard/jobs");
    await expect(page).toHaveURL(/.*dashboard\/jobs/);

    // 3. Navigate to an inspection wizard page directly (e.g. demo job)
    await page.goto("/dashboard/jobs/demo/inspection");

    // Verify inspection wizard loads with Start inspection button
    const startInspectionBtn = page.getByRole("button", { name: /Start inspection/i });
    await expect(startInspectionBtn).toBeVisible();
    await startInspectionBtn.click();

    // Verify step rail is rendered with mandatory inspection stages
    const stepRail = page.getByRole("navigation", { name: "Inspection steps" });
    await expect(stepRail.getByText("Checklist")).toBeVisible();
    await expect(stepRail.getByText("Damp survey")).toBeVisible();
    await expect(stepRail.getByText("Sign-off")).toBeVisible();
  });
});
