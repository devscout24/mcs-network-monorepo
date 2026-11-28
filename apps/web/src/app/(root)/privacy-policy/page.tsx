import type { Metadata } from "next";
import Script from "next/script";
import { LegalHeader } from "@/components/legal/legal-header";
import { LegalBody } from "@/components/legal/legal-body";
import { legalService } from "@/lib/api/services/legal.service";

export async function generateMetadata(): Promise<Metadata> {
  const doc = await legalService.getLegalDocument("privacy-policy");
  const title = doc.meta?.title || `${doc.title} | MCS Network`;
  const description =
    doc.meta?.description ||
    doc.subtitle ||
    "How MCS Network collects, uses, and protects your personal information across our UK leisure vehicle engineer network and booking services.";

  return {
    title,
    description,
    alternates: {
      canonical: "/privacy-policy",
    },
    openGraph: {
      title,
      description,
      url: "https://mcsnetwork.co.uk/privacy-policy",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * Privacy Policy Page implementing Figma node 817:117.
 * Fully dynamic via Laravel CMS API (/api/content/pages/privacy-policy) with
 * seamless fallback to local constants.
 */
export default async function PrivacyPolicyPage() {
  const document = await legalService.getLegalDocument("privacy-policy");

  const privacySchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: document.title,
    description: document.subtitle,
    url: "https://mcsnetwork.co.uk/privacy-policy",
    publisher: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="privacy-policy-schema" type="application/ld+json">
        {JSON.stringify(privacySchema)}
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
