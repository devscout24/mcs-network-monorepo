import { test, expect } from "../src/fixtures/test-fixtures";
import { uniqueEmail, uniqueId } from "../src/fixtures/test-data";
import { ContactAndApplyPage } from "../src/pages/contact-and-apply.page";

test.describe("Contact Inquiries, Newsletter Subscription & Engineer Applications", () => {
  test("customer submits a real contact inquiry that persists in Laravel MySQL and is manageable by Admin", async ({
    page,
    api,
    runtimeMonitor,
  }) => {
    const email = uniqueEmail("contact");
    const fullName = `E2E Contact ${uniqueId("user")}`;
    const contactPage = new ContactAndApplyPage(page);

    await contactPage.submitContactInquiry({
      fullName,
      email,
      phone: "07700 900123",
      message: "Automated E2E inquiry verifying live Laravel persistence and admin inbox.",
    });

    // Verify real database persistence via Admin API
    const contacts = await api.listAdminContacts();
    const created = contacts.find((c) => c.email === email);
    expect(created, `Expected contact ${email} to persist in Admin /api/admin/contacts`).toBeTruthy();

    // Admin resolves and cleans up test inquiry
    const adminToken = await api.getAdminToken();
    const resolveRes = await api.put(`/admin/contacts/${created!.id}/resolve`, {}, adminToken);
    expect(resolveRes.status()).toBe(200);

    await api.deleteAdminContact(created!.id);
    runtimeMonitor.assertHealthy();
  });

  test("visitor subscribes to newsletter on /news and can unsubscribe cleanly", async ({
    page,
    api,
    runtimeMonitor,
  }) => {
    const email = uniqueEmail("newsletter");
    const contactPage = new ContactAndApplyPage(page);

    await contactPage.subscribeNewsletterFromNewsPage(email);

    // Verify subscriber exists in Admin subscribers API
    const adminToken = await api.getAdminToken();
    const subRes = await api.get("/admin/subscribers?per_page=100", adminToken);
    expect(subRes.status()).toBe(200);
    const subText = await subRes.text();
    expect(subText).toContain(email);

    // Verify public unsubscribe endpoint works end-to-end
    const unsubRes = await api.post("/newsletter/unsubscribe", { email });
    expect(unsubRes.status()).toBeLessThan(300);
    runtimeMonitor.assertHealthy();
  });

  test("engineer application rejects invalid UK postcode client-side, then submits real application & Admin rejects test record", async ({
    page,
    api,
    runtimeMonitor,
  }) => {
    await page.goto("/engineer-application");
    await expect(page.locator("#fullName")).toBeVisible();

    // Negative test: invalid UK postcode must be blocked before hitting backend
    await page.fill("#fullName", "Invalid Postcode Engineer");
    await page.fill("#email", uniqueEmail("invalid-pc"));
    await page.fill("#phone", "07700 900555");
    await page.fill("#location", "NOTVALID");
    await page.locator('form button[type="submit"]').click();
    await expect(page.getByText(/valid UK postcode/i).first()).toBeVisible();

    // Positive test: valid UK postcode submits live to POST /api/engineers/apply
    const applicantEmail = uniqueEmail("applicant");
    const applicantName = `E2E Engineer ${uniqueId("eng")}`;
    const applyPage = new ContactAndApplyPage(page);
    await applyPage.submitEngineerApplication({
      fullName: applicantName,
      email: applicantEmail,
      phone: "07700 900654",
      postcode: "LS1 2AB",
    });

    await expect(page.locator("body")).toContainText(/Application|Received|Thank/i);

    // Verify real persistence in Admin Applications list and exercise Admin Reject workflow
    const applications = await api.listAdminApplications();
    const created = applications.find((a) => a.email === applicantEmail);
    expect(
      created,
      `Expected application ${applicantEmail} in /api/admin/applications`
    ).toBeTruthy();

    const adminToken = await api.getAdminToken();
    const rejectRes = await api.post(
      `/admin/applications/${created!.id}/reject`,
      { reason: "E2E automated verification cleanup" },
      adminToken
    );
    expect(rejectRes.status()).toBe(200);
    runtimeMonitor.assertHealthy();
  });
});
