export const E2E_URLS = {
  web: (process.env.E2E_WEB_URL || "http://localhost:3000").replace(/\/+$/, ""),
  apiOrigin: (process.env.E2E_API_URL || "http://127.0.0.1:8000").replace(/\/+$/, ""),
  api: `${(process.env.E2E_API_URL || "http://127.0.0.1:8000").replace(/\/+$/, "")}/api`,
  admin: `${(process.env.E2E_API_URL || "http://127.0.0.1:8000").replace(/\/+$/, "")}/admin`,
  revalidateSecret: process.env.REVALIDATE_SECRET || "mcs-network-revalidate-secret",
} as const;

export const SEEDED_ACCOUNTS = {
  admin: {
    email: "admin@mcsnetwork.co.uk",
    password: "Password123!",
  },
  superAdmin: {
    email: "superadmin@mcsnetwork.co.uk",
    password: "Password123!",
  },
  engineerTom: {
    name: "Tom Mitchell",
    email: "tom@mcsnetwork.co.uk",
    password: "Password123!",
    slug: "tom-mitchell",
  },
  engineerDave: {
    name: "Dave Miller",
    email: "dave@mcsnetwork.co.uk",
    password: "Password123!",
  },
} as const;

export const UK_TEST_LOCATIONS = {
  leedsCovered: {
    addressLine1: "42 Park Row",
    townCity: "Leeds",
    postcode: "LS1 5JL",
  },
  headingleyCovered: {
    addressLine1: "18 Otley Road",
    townCity: "Leeds",
    postcode: "LS6 2AA",
  },
} as const;

export function uniqueId(prefix = "e2e"): string {
  return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
}

export function uniqueEmail(prefix = "e2e"): string {
  return `${uniqueId(prefix)}@example.com`;
}

export function futureDateIso(daysAhead = 5): string {
  const date = new Date();
  date.setDate(date.getDate() + daysAhead);
  return date.toISOString().slice(0, 10);
}
