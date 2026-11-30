import type { Metadata } from "next";
import { NavBar } from "@/components/common/nav-bar";
import { Footer } from "@/components/common/footer";
import { globalService } from "@/lib/api/services/global.service";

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

export default async function PublicLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const globalData = await globalService?.getGlobal?.();
  const footer = globalData?.footer;

  return (
    <>
      <NavBar />
      <div className="flex-1 flex flex-col">
        {children}
      </div>
      <Footer
        quickLinks={footer?.quickLinks}
        servicesLinks={footer?.servicesLinks}
        contactInfo={footer?.contactInfo}
        legalLinks={footer?.legalLinks}
        socialLinks={footer?.socialLinks}
        description={footer?.description || footer?.short_description}
        copyright={footer?.copyright || footer?.copyright_text}
      />
    </>
  );
}
