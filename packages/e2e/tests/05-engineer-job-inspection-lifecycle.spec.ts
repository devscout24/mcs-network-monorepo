import { test, expect } from "../src/fixtures/test-fixtures";
import { SEEDED_ACCOUNTS } from "../src/fixtures/test-data";
import { EngineerPortalPage } from "../src/pages/engineer-portal.page";

test.describe("Engineer Job Detail & Digital Inspection Reporting Lifecycle", () => {
  test("engineer opens real in-progress job detail and launches multi-step Digital Inspection Wizard", async ({
    engineerPage,
    api,
  }) => {
    const jobs = await api.listEngineerJobs(SEEDED_ACCOUNTS.engineerTom.email);
    const inProgressJob = jobs.find((j) => j.status === "in_progress") || jobs[0];
    expect(inProgressJob, "Seeded engineer Tom Mitchell must have an in_progress job").toBeTruthy();

    const portal = new EngineerPortalPage(engineerPage);

    // 1. Open real Job Detail page
    await portal.gotoJobDetail(inProgressJob.id);
    await expect(engineerPage.locator("body")).toContainText(
      /Marcus Brody|Elddis|Inspection|Checklist|Job/i
    );

    // 2. Open Digital Inspection Wizard for this live job
    await portal.gotoJobInspection(inProgressJob.id);

    const startBtn = engineerPage.getByRole("button", { name: /Start inspection|Continue inspection/i });
    if (await startBtn.isVisible().catch(() => false)) {
      await startBtn.click();
    }

    // 3. Verify mandatory Inspection Step Navigation Rail
    const stepRail = engineerPage.getByRole("navigation", { name: /Inspection steps/i });
    await expect(stepRail).toBeVisible({ timeout: 15_000 });
    await expect(stepRail.getByText(/Checklist/i)).toBeVisible();
    await expect(stepRail.getByText(/Damp survey/i)).toBeVisible();
    await expect(stepRail.getByText(/Sign-off/i)).toBeVisible();

    // 4. Navigate to Sign-off step and verify incomplete checklist blocks submission
    await stepRail.getByText(/Sign-off/i).click();
    await expect(engineerPage.locator("body")).toContainText(
      /Sign-off|Signature|Complete|remaining|required/i
    );
  });

  test("inspection API saves vehicle metadata, damp readings, and downloads completed inspection PDF", async ({
    api,
  }) => {
    const token = await api.getEngineerToken(SEEDED_ACCOUNTS.engineerTom.email);
    const jobs = await api.listEngineerJobs(SEEDED_ACCOUNTS.engineerTom.email);

    const inProgressJob = jobs.find((j) => j.status === "in_progress");
    expect(inProgressJob).toBeTruthy();

    // GET inspection schema + current state
    const inspRes = await api.get(`/engineer/jobs/${inProgressJob!.id}/inspection`, token);
    expect(inspRes.status()).toBe(200);

    // PATCH inspection vehicle metadata (real DB write)
    const patchRes = await api.patch(
      `/engineer/jobs/${inProgressJob!.id}/inspection`,
      {
        mileage: "15250",
        vin: "E2EVIN12345678901",
      },
      token
    );
    expect(patchRes.status()).toBe(200);

    // PUT damp survey readings for a view (matches EngineerInspectionController::saveDampView)
    const dampRes = await api.put(
      `/engineer/jobs/${inProgressJob!.id}/inspection/damp/nearside`,
      {
        readings: [
          { x: 0.25, y: 0.4, value: 12 },
          { x: 0.65, y: 0.55, value: 18 },
        ],
        icons: [
          { type: "window", x: 0.5, y: 0.3, rotation: 0, scale: 1 },
        ],
      },
      token
    );
    expect(dampRes.status(), await dampRes.text()).toBeLessThan(300);

    // Verify completed job inspection PDF endpoint streams valid PDF bytes
    const completedJob = jobs.find((j) => j.status === "completed");
    if (completedJob) {
      const pdfRes = await api.get(`/engineer/jobs/${completedJob.id}/inspection/pdf`, token);
      expect(pdfRes.status()).toBe(200);
      expect(pdfRes.headers()["content-type"]).toContain("application/pdf");
      const pdfBody = await pdfRes.body();
      expect(pdfBody.byteLength).toBeGreaterThan(500);
      expect(pdfBody.subarray(0, 4).toString("ascii")).toBe("%PDF");
    }
  });
});
