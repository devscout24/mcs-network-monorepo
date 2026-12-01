import type { Metadata } from "next";
import localFont from "next/font/local";
import "./globals.css";
import { cn } from "@/lib/utils";
import { Toaster } from "sonner";

const manrope = localFont({
  src: "./fonts/manrope-latin.woff2",
  variable: "--font-sans",
  display: "swap",
  weight: "200 800",
});

const geistSans = localFont({
  src: "./fonts/geist-latin.woff2",
  variable: "--font-geist-sans",
  display: "swap",
  weight: "100 900",
});

const geistMono = localFont({
  src: "./fonts/geist-mono-latin.woff2",
  variable: "--font-geist-mono",
  display: "swap",
  weight: "100 900",
});

export const metadata: Metadata = {
  metadataBase: new URL("https://mcsnetwork.co.uk"),
  title: "MCS Network | Motorhome & Caravan Engineer Services UK",
  description:
    "Certified motorhome and caravan engineers across the UK. Book habitation checks, gas safety checks, electrical inspections, damp and water checks, and repairs with transparent pricing.",
  alternates: {
    canonical: "/",
  },
  openGraph: {
    title: "MCS Network | Motorhome & Caravan Engineer Services UK",
    description:
      "Book certified, insured motorhome and caravan engineers across the UK for habitation checks, gas safety, electrical work, and repairs.",
    url: "https://mcsnetwork.co.uk",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
  twitter: {
    card: "summary_large_image",
    title: "MCS Network | Motorhome & Caravan Engineer Services UK",
    description:
      "Certified motorhome and caravan engineers across the UK. Transparent pricing, secure booking, and trusted service.",
  },
};

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html
      lang="en"
      className={cn(
        "h-full",
        "antialiased",
        geistSans.variable,
        geistMono.variable,
        "font-sans",
        manrope.variable
      )}
    >
      <body className="min-h-full flex flex-col" suppressHydrationWarning>
        {children}
        <Toaster position="top-center" richColors />
      </body>
    </html>
  );
}
