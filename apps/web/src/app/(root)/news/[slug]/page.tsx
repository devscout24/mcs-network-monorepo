import type { Metadata } from "next";
import { notFound } from "next/navigation";
import Script from "next/script";
import { ArticleContent } from "@/components/news/article-content";
import { newsService } from "@/lib/api/services/news.service";

export const revalidate = 60;
export const dynamicParams = true;

interface ArticlePageProps {
  params: Promise<{
    slug: string;
  }>;
}

/**
 * Generate static params for all known published news articles.
 */
export async function generateStaticParams() {
  const publishedPosts = await newsService.getArticles({ per_page: 50 });
  return publishedPosts.map((post) => ({
    slug: post.slug,
  }));
}

/**
 * Dynamic metadata for article detail pages.
 */
export async function generateMetadata({
  params,
}: ArticlePageProps): Promise<Metadata> {
  const { slug } = await params;
  const post = await newsService.getArticleBySlug(slug);

  if (!post) {
    return {
      title: "Article Not Found | MCS Network",
    };
  }

  return {
    title: `${post.title} | MCS Network News`,
    description: post.excerpt,
    alternates: {
      canonical: `/news/${post.slug}`,
    },
    openGraph: {
      title: post.title,
      description: post.excerpt,
      url: `https://mcsnetwork.co.uk/news/${post.slug}`,
      siteName: "MCS Network",
      locale: "en_GB",
      type: "article",
      publishedTime: post.publishedAt || post.date,
      authors: [post.author.name],
    },
  };
}

/**
 * News Article Detail Page implementing Figma node 1039:2512.
 * Fully dynamic and CMS-connected via newsService:
 * - Breadcrumb navigation
 * - Category badge, title, author/read-time metadata
 * - Hero photography with sample caption
 * - Full narrative article content sanitized with DOMPurify
 * - 3-column related articles grid
 */
export default async function NewsArticlePage({ params }: ArticlePageProps) {
  const { slug } = await params;
  const post = await newsService.getArticleBySlug(slug);

  if (!post) {
    notFound();
  }

  // Pick up to 3 other published posts as related articles
  const allArticles = await newsService.getArticles({ per_page: 6 });
  const relatedPosts = allArticles.filter((p) => p.slug !== post.slug).slice(0, 3);

  const articleSchema = {
    "@context": "https://schema.org",
    "@type": "BlogPosting",
    headline: post.title,
    description: post.excerpt,
    datePublished: post.publishedAt || post.date,
    author: {
      "@type": "Person",
      name: post.author.name,
    },
    publisher: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
    mainEntityOfPage: {
      "@type": "WebPage",
      "@id": `https://mcsnetwork.co.uk/news/${post.slug}`,
    },
  };

  return (
    <>
      <Script id="article-detail-schema" type="application/ld+json">
        {JSON.stringify(articleSchema)}
      </Script>
      <main className="w-full bg-background min-h-screen">
        <ArticleContent post={post} relatedPosts={relatedPosts} />
      </main>
    </>
  );
}
