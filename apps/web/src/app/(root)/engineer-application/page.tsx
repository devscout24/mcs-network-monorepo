import type { Metadata } from "next";
import Script from "next/script";
import { BenefitsPanel } from "@/components/engineer/benefits-panel";
import { ApplicationFormCard } from "@/components/engineer/application-form-card";
import { engineerService } from "@/lib/api/services/engineer.service";

export async function generateMetadata(): Promise<Metadata> {
  const data = await engineerService.getEngineerApplicationPage();
  return {
    title: data.meta.title,
    description: data.meta.description,
    alternates: {
      canonical: "/engineer-application",
    },
    openGraph: {
      title: data.meta.title,
      description: data.meta.description,
      url: "https://mcsnetwork.co.uk/engineer-application",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * Engineer Application Page implementing Figma node 517:7050.
 * Two-column responsive layout dynamically wired to CMS:
 * - Left column: BenefitsPanel with category tag, headline, description, and checklist
 * - Right column: ApplicationFormCard with applicant details form and live API submission
 */
export default async function EngineerApplicationPage() {
  const pageData = await engineerService.getEngineerApplicationPage();

  const applicationSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: pageData.panel.title || "Apply to Join MCS Network",
    description: pageData.panel.description,
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="engineer-application-schema" type="application/ld+json">
        {JSON.stringify(applicationSchema)}
      </Script>
      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center">
        <section className="w-full py-12 sm:py-16 lg:py-24">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-start">
              {/* Left Column: Information & Benefits Panel (Figma node 517:7050 left) */}
              <div className="pt-2 lg:pt-4">
                <BenefitsPanel content={pageData.panel} />
              </div>

              {/* Right Column: Application Form Card (Figma node 517:7050 right) */}
              <div>
                <ApplicationFormCard content={pageData.form} />
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
