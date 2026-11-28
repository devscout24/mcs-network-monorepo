import type { Metadata } from "next";
import Script from "next/script";
import { NewsFeed } from "@/components/news/news-feed";
import { NewsletterBand } from "@/components/news/newsletter-band";
import { newsService } from "@/lib/api/services/news.service";

export const revalidate = 60;

export async function generateMetadata(): Promise<Metadata> {
  const { header } = await newsService.getNewsPageData();
  const title = `${header.title} | MCS Network`;
  const description = header.description;

  return {
    title,
    description,
    alternates: {
      canonical: "/news",
    },
    openGraph: {
      title,
      description,
      url: "https://mcsnetwork.co.uk/news",
      siteName: "MCS Network",
      locale: "en_GB",
      type: "website",
    },
  };
}

/**
 * News Listing Page implementing Figma node 817:79.
 * Fully dynamic and CMS-connected via newsService:
 * - Header with category tag, title, and description from CMS
 * - Filterable news feed with live featured post and 3-column articles grid
 * - Newsletter subscription callout band wired to POST /api/newsletter/subscribe
 */
export default async function NewsPage() {
  const { header, featuredPost, posts, categories, newsletter } =
    await newsService.getNewsPageData();

  const newsSchema = {
    "@context": "https://schema.org",
    "@type": "Blog",
    name: "MCS Network News",
    description: "Updates, servicing tips, and stories from MCS Network engineers.",
    url: "https://mcsnetwork.co.uk/news",
    publisher: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="news-listing-schema" type="application/ld+json">
        {JSON.stringify(newsSchema)}
      </Script>
      <main className="w-full bg-background min-h-screen">
        {/* 1. Page Header (Figma node 817:79 top) */}
        <section className="w-full pt-10 sm:pt-14 pb-4 sm:pb-6 text-center">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto flex flex-col items-center">
            <span className="text-xs font-bold tracking-widest uppercase text-primary mb-2">
              {header.tag}
            </span>
            <h1 className="text-3xl sm:text-4xl md:text-5xl font-extrabold tracking-tight text-foreground leading-[1.15]">
              {header.title}
            </h1>
            <p className="mt-2.5 text-sm sm:text-base text-muted-foreground leading-relaxed max-w-xl">
              {header.description}
            </p>
          </div>
        </section>

        {/* 2. Main News Content: Categories, Featured Post, and Articles Grid */}
        <section className="w-full pb-16 sm:pb-20">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
            <NewsFeed
              featuredPost={featuredPost}
              posts={posts}
              categories={categories}
            />
          </div>
        </section>

        {/* 3. Newsletter Subscription Band (Figma node 817:79 bottom) */}
        <NewsletterBand
          title={newsletter.title}
          description={newsletter.description}
          placeholder={newsletter.placeholder}
          buttonText={newsletter.buttonText}
        />
      </main>
    </>
  );
}
