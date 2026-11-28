import type { Metadata } from "next";
import Script from "next/script";
import { ApplicationConfirmation } from "@/components/engineer/application-confirmation";
import { APPLICATION_CONFIRMATION } from "@/constants/engineer";

export const metadata: Metadata = {
  title: "Application Received | MCS Network",
  description:
    "Thank you for applying to join MCS Network. Our team will review your details and reach out to discuss next steps.",
  alternates: {
    canonical: "/engineer-application/confirmation",
  },
  openGraph: {
    title: "Application Received | MCS Network",
    description:
      "Thank you for applying to join MCS Network. Our team will review your details and reach out to discuss next steps.",
    url: "https://mcsnetwork.co.uk/engineer-application/confirmation",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

/**
 * Engineer Application Confirmation Page implementing Figma node 517:7079.
 * Displays application received state with success icon, headline, description,
 * and informational note callout.
 */
export default function EngineerApplicationConfirmationPage() {
  const confirmationSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: "Application Received",
    description:
      "Your application to join MCS Network as an engineer has been received.",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="engineer-confirmation-schema" type="application/ld+json">
        {JSON.stringify(confirmationSchema)}
      </Script>
      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center justify-center">
        <section className="w-full">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <ApplicationConfirmation content={APPLICATION_CONFIRMATION} />
          </div>
        </section>
      </main>
    </>
  );
}
