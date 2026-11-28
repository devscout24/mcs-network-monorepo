import { describe, it, expect, mock, beforeEach, afterEach } from "bun:test";
import { homepageService } from "@/lib/api/services/homepage.service";
import { aboutService } from "@/lib/api/services/about.service";
import { trainingService } from "@/lib/api/services/training.service";
import { bookingService } from "@/lib/api/services/booking.service";
import { HOMEPAGE_HERO, HOMEPAGE_FEATURES } from "@/constants/homepage";
import { ABOUT_PAGE_HEADER, ABOUT_STATS } from "@/constants/about";
import { TRAINING_HERO, TRAINING_BENEFITS } from "@/constants/training";
import { BOOKING_SERVICES } from "@/constants/booking";

describe("Service Fallback Degradation (Zero-Crash Guarantee)", () => {
  const originalFetch = globalThis.fetch;

  beforeEach(() => {
    // Simulate complete backend outage or network drop
    globalThis.fetch = mock(() =>
      Promise.reject(new Error("ECONNREFUSED: Connection refused by 127.0.0.1:8000"))
    ) as unknown as typeof fetch;
  });

  afterEach(() => {
    globalThis.fetch = originalFetch;
  });

  it("homepageService returns static fallback content when backend is down", async () => {
    const pageData = await homepageService.getHomePage();

    expect(pageData).toBeDefined();
    expect(pageData.hero.title).toBe(HOMEPAGE_HERO.title);
    expect(pageData.features.length).toBe(HOMEPAGE_FEATURES.length);
  });

  it("aboutService returns static fallback content when backend is down", async () => {
    const aboutData = await aboutService.getAboutPage();

    expect(aboutData).toBeDefined();
    expect(aboutData.header.title).toBe(ABOUT_PAGE_HEADER.title);
    expect(aboutData.stats.length).toBe(ABOUT_STATS.length);
  });

  it("trainingService returns static fallback content when backend is down", async () => {
    const trainingData = await trainingService.getTrainingPage();

    expect(trainingData).toBeDefined();
    expect(trainingData.hero.title).toBe(TRAINING_HERO.title);
    expect(trainingData.benefits.length).toBe(TRAINING_BENEFITS.length);
  });

  it("bookingService returns active fallback services when catalog endpoint fails", async () => {
    const services = await bookingService.getBookingServices();

    expect(services).toBeDefined();
    expect(Array.isArray(services)).toBe(true);
    expect(services.length).toBe(BOOKING_SERVICES.length);
    expect(services[0].title).toBe(BOOKING_SERVICES[0].title);
  });
});
