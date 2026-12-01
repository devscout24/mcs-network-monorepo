/**
 * @file tests/components/booking-qr-code.test.tsx
 * @description Verifies BookingQrCode encodes the engineer's real booking URL into a distinct scannable QR matrix.
 */

import { describe, it, expect, afterEach } from "bun:test";
import React from "react";
import { renderComponent, cleanupDom } from "../dom-helper";
import { BookingQrCode } from "@/components/dashboard/booking-qr-code";

describe("BookingQrCode component (Real Scannable QR Encoding)", () => {
  afterEach(async () => {
    await cleanupDom();
  });

  it("encodes the engineer's real booking URL and generates distinct QR matrices for distinct URLs", async () => {
    const first = await renderComponent(
      <BookingQrCode
        bookingUrl="https://mcsnetwork.co.uk/book/brian-scotland-1"
        slug="brian-scotland-1"
        engineerName="Brian Scotland"
      />
    );

    const firstContainer = first.querySelector("[data-qr-url]");
    expect(firstContainer?.getAttribute("data-qr-url")).toBe(
      "https://mcsnetwork.co.uk/book/brian-scotland-1"
    );

    const firstRects = Array.from(first.querySelectorAll("svg g rect")).map(
      (r) => `${r.getAttribute("x")},${r.getAttribute("y")}`
    );
    expect(firstRects.length).toBeGreaterThan(100);
    await cleanupDom();

    const second = await renderComponent(
      <BookingQrCode
        bookingUrl="https://mcsnetwork.co.uk/book/alex-glasgow-2"
        slug="alex-glasgow-2"
        engineerName="Alex Glasgow"
      />
    );

    const secondRects = Array.from(second.querySelectorAll("svg g rect")).map(
      (r) => `${r.getAttribute("x")},${r.getAttribute("y")}`
    );
    expect(secondRects.length).toBeGreaterThan(100);
    expect(firstRects.join("|")).not.toBe(secondRects.join("|"));
  });
});
