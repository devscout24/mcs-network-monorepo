import type { Metadata } from "next";
import Script from "next/script";
import { LegalHeader } from "@/components/legal/legal-header";
import { LegalBody } from "@/components/legal/legal-body";
import { legalService } from "@/lib/api/services/legal.service";

export async function generateMetadata(): Promise<Metadata> {
  const doc = await legalService.getLegalDocument("terms-and-services");
  const title = doc.meta?.title || `${doc.title} | MCS Network`;
  const description =
    doc.meta?.description ||
    doc.subtitle ||
    "Terms and conditions governing your use of MCS Network's leisure vehicle engineer booking platform and servicing network across the UK.";

  return {
    title,
    description,
    alternates: {
      canonical: "/terms-and-services",
    },
    openGraph: {
      title,
      description,
      url: "https://mcsnetwork.co.uk/terms-and-services",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * Terms & Services Page implementing Figma node 817:98.
 * Fully dynamic via Laravel CMS API (/api/content/pages/terms-and-services) with
 * seamless fallback to local constants.
 */
export default async function TermsAndServicesPage() {
  const document = await legalService.getLegalDocument("terms-and-services");

  const termsSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: document.title,
    description: document.subtitle,
    url: "https://mcsnetwork.co.uk/terms-and-services",
    publisher: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="terms-and-services-schema" type="application/ld+json">
        {JSON.stringify(termsSchema)}
      </Script>
      <main className="w-full bg-background min-h-screen">
        <LegalHeader
          tag={document.tag}
          title={document.title}
          subtitle={document.subtitle}
        />
        <LegalBody document={document} />
      </main>
    </>
  );
}
