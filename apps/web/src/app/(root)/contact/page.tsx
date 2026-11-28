import type { Metadata } from "next";
import Script from "next/script";
import { ContactForm } from "@/components/contact/contact-form";
import { ContactInfoCard } from "@/components/contact/contact-info-card";
import { ContactMapPlaceholder } from "@/components/contact/contact-map-placeholder";
import { contactService } from "@/lib/api/services/contact.service";

export async function generateMetadata(): Promise<Metadata> {
  const { meta } = await contactService.getContactPage();
  const title = meta?.title || "Contact Us | MCS Network - UK Leisure Vehicle Engineers";
  const description =
    meta?.description ||
    "Get in touch with MCS Network. Questions about booking a mobile motorhome or caravan service, or becoming a certified engineer across the UK.";

  return {
    title,
    description,
    alternates: {
      canonical: "/contact",
    },
    openGraph: {
      title,
      description,
      url: "https://mcsnetwork.co.uk/contact",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * Contact Page implementing Figma node 502:6512.
 * Fully dynamic via Laravel CMS API (/api/content/pages/contact) with fallback to local constants:
 * - Header banner with category tag, title, and descriptive copy
 * - Left column: "Send Us a Message" contact form with fixed inputs and live API submission
 * - Right column: Dark navy contact info card + coverage map placeholder
 */
export default async function ContactPage() {
  const { header, panelItems, mapLabel } = await contactService.getContactPage();

  const contactSchema = {
    "@context": "https://schema.org",
    "@type": "ContactPage",
    name: header.title || "Contact MCS Network",
    description: header.description,
    mainEntity: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
      contactPoint: {
        "@type": "ContactPoint",
        telephone: "0330 127 6009",
        contactType: "customer service",
        areaServed: "GB",
        availableLanguage: "en",
      },
      address: {
        "@type": "PostalAddress",
        streetAddress: "Rogart Street Campus, 4 Rogart Street",
        addressLocality: "Glasgow",
        postalCode: "G40 2AA",
        addressCountry: "GB",
      },
    },
  };

  return (
    <>
      <Script id="mcs-contact-schema" type="application/ld+json">
        {JSON.stringify(contactSchema)}
      </Script>

      <main className="flex min-h-screen flex-col bg-background">
        {/* Page Intro / Header Banner (Figma node 502:6514) */}
        <section className="w-full pt-12 sm:pt-16 md:pt-20 pb-8 sm:pb-12">
          <div className="section-container px-4 sm:px-6 lg:px-8 text-center">
            <div className="max-w-2xl mx-auto">
              <span className="text-xs font-bold uppercase tracking-widest text-primary">
                {header.tag}
              </span>

              <h1 className="mt-3 text-3xl sm:text-4xl md:text-5xl font-black tracking-tight text-foreground leading-[1.12]">
                {header.title}
              </h1>

              <p className="mt-4 text-sm sm:text-base md:text-lg text-muted-foreground leading-relaxed">
                {header.description}
              </p>
            </div>
          </div>
        </section>

        {/* Form and Contact Information Grid (Figma node 502:6517) */}
        <section className="w-full pb-16 sm:pb-24 lg:pb-32">
          <div className="section-container px-4 sm:px-6 lg:px-8">
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
              {/* Left Column: Fixed Send Us a Message Card (Figma node 502:6518) */}
              <div className="lg:col-span-7">
                <ContactForm />
              </div>

              {/* Right Column: Contact Details Card + Map Area (Figma node 502:6537) */}
              <div className="lg:col-span-5 flex flex-col gap-6">
                <ContactInfoCard items={panelItems} />
                <ContactMapPlaceholder label={mapLabel} />
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
