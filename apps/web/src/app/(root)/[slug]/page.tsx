import type { Metadata } from "next";
import Script from "next/script";
import { notFound } from "next/navigation";
import { LegalHeader } from "@/components/legal/legal-header";
import { LegalBody } from "@/components/legal/legal-body";
import { legalService } from "@/lib/api/services/legal.service";

interface DynamicCmsPageProps {
  params: Promise<{
    slug: string;
  }>;
}

/**
 * Pre-generate known dynamic CMS pages at build time.
 */
export async function generateStaticParams() {
  const dynamicPages = await legalService.getAllDynamicPages();
  return dynamicPages.map((page) => ({
    slug: page.slug,
  }));
}

/**
 * Generates dynamic SEO metadata from CMS page configuration.
 */
export async function generateMetadata({
  params,
}: DynamicCmsPageProps): Promise<Metadata> {
  const { slug } = await params;
  const doc = await legalService.getDynamicPage(slug);

  if (!doc) {
    return {
      title: "Page Not Found | MCS Network",
      description: "The requested document or policy could not be found.",
    };
  }

  const title = doc.meta?.title || `${doc.title} | MCS Network`;
  const description = doc.meta?.description || doc.subtitle || "";

  return {
    title,
    description,
    alternates: {
      canonical: `/${slug}`,
    },
    openGraph: {
      title,
      description,
      url: `https://mcsnetwork.co.uk/${slug}`,
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * Dynamic CMS Page handler for custom pages, policies, warranties,
 * or legal documents deployed via the Laravel Admin Dashboard.
 */
export default async function DynamicCmsPage({
  params,
}: DynamicCmsPageProps) {
  const { slug } = await params;
  const doc = await legalService.getDynamicPage(slug);

  // If page does not exist in CMS or is inactive, trigger Next.js 404
  if (!doc) {
    notFound();
  }

  const pageSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: doc.title,
    description: doc.subtitle,
    url: `https://mcsnetwork.co.uk/${slug}`,
    publisher: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id={`dynamic-page-schema-${slug}`} type="application/ld+json">
        {JSON.stringify(pageSchema)}
      </Script>
      <main className="w-full bg-background min-h-screen">
        <LegalHeader
          tag={doc.tag}
          title={doc.title}
          subtitle={doc.subtitle}
        />
        <LegalBody document={doc} />
      </main>
    </>
  );
}
