/**
 * @file src/app/dashboard/booking-link/page.tsx
 * @description Engineer Dashboard — Booking Link and QR Code screen implementing Figma node-id=1185-2523.
 */

import type { Metadata } from "next";
import { DashboardShell } from "@/components/dashboard/dashboard-shell";
import { BookingLinkView } from "@/components/dashboard/booking-link-view";

export const metadata: Metadata = {
  title: "Booking Link & QR Code | Engineer Dashboard — MCS Network",
  description:
    "Share your personal booking link or flyer QR code with motorhome and caravan customers across the UK.",
};

export default function BookingLinkPage() {
  return (
    <DashboardShell
      title="Booking Link"
      activeRoute="/dashboard/booking-link"
      hideBreadcrumb={true}
    >
      <BookingLinkView />
    </DashboardShell>
  );
}
