/**
 * @file tests/components/footer-social.test.tsx
 * @description Verifies Facebook & Instagram social icon links and updated service anchors in Footer.
 */

import { describe, it, expect, afterEach } from "bun:test";
import React from "react";
import { renderComponent, cleanupDom } from "../dom-helper";
import { Footer } from "@/components/common/footer";
import { ContactMapPlaceholder } from "@/components/contact/contact-map-placeholder";

describe("Footer Social Media Icons & Service Anchors", () => {
  afterEach(async () => {
    await cleanupDom();
  });

  it("renders Facebook and Instagram icon links with client URLs by default", async () => {
    const { querySelector } = await renderComponent(<Footer />);

    const fb = querySelector('a[aria-label="MCS Network on Facebook"]') as HTMLAnchorElement | null;
    const ig = querySelector('a[aria-label="MCS Network on Instagram"]') as HTMLAnchorElement | null;

    expect(fb !== null).toBe(true);
    expect(ig !== null).toBe(true);
    expect(fb?.getAttribute("href")).toBe("https://www.facebook.com/mcsnetworkuk");
    expect(ig?.getAttribute("href")).toContain("instagram.com/mcsnetworkuk");
    expect(fb?.getAttribute("target")).toBe("_blank");
    expect(ig?.getAttribute("target")).toBe("_blank");
  });

  it("renders dynamic social links passed from CMS / Admin Settings", async () => {
    const { querySelector } = await renderComponent(
      <Footer
        socialLinks={{
          facebook: "https://www.facebook.com/custompage",
          instagram: "https://www.instagram.com/custompage",
        }}
      />
    );

    const fb = querySelector('a[aria-label="MCS Network on Facebook"]') as HTMLAnchorElement | null;
    const ig = querySelector('a[aria-label="MCS Network on Instagram"]') as HTMLAnchorElement | null;

    expect(fb?.getAttribute("href")).toBe("https://www.facebook.com/custompage");
    expect(ig?.getAttribute("href")).toBe("https://www.instagram.com/custompage");
  });

  it("links footer services to real database service slugs", async () => {
    const { querySelectorAll } = await renderComponent(<Footer />);
    const hrefs = Array.from(querySelectorAll("a")).map((a) => a.getAttribute("href"));

    expect(hrefs).toContain("/services#twin-axle-caravan-servicing");
    expect(hrefs).toContain("/services#electrical-checks");
    expect(hrefs).toContain("/services#water-damp-checks");
    expect(hrefs).toContain("/services#repairs");
  });

  it("renders Scotland launch copy in Footer and ContactMapPlaceholder without England/Wales copy", async () => {
    const { container: footerContainer } = await renderComponent(<Footer />);
    expect(footerContainer.textContent).toContain("Launching across Scotland, coming soon UK-wide");

    const { container: mapContainer } = await renderComponent(<ContactMapPlaceholder />);
    expect(mapContainer.textContent).toContain("Scotland");
    expect(mapContainer.textContent).not.toContain("England, Scotland & Wales");
  });
});
