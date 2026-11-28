import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { Badge } from "@/components/ui/badge";
import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from "@/components/ui/breadcrumb";
import type { BlogPost } from "@/interface/news";

import { PostCard } from "@/components/news/post-card";
import { RECENT_POSTS } from "@/constants/news";
import { parseSafeHtml } from "@/lib/html-parser";

/**
 * Props for the {@link ArticleContent} component.
 */
export interface ArticleContentProps {
  /** Post data object. */
  post: BlogPost;
  /** Related posts displayed at the bottom. Defaults to first 3 items of {@link RECENT_POSTS}. */
  relatedPosts?: readonly BlogPost[];
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the full article detail page layout.
 * Includes breadcrumbs, category tag, headline, author bar, hero image, caption,
 * formatted body paragraphs, and 3-column related articles grid.
 * Implements Figma node 1039:2512.
 */
export function ArticleContent({
  post,
  relatedPosts = RECENT_POSTS.slice(0, 3),
  className,
}: ArticleContentProps) {
  const heroImage = post.detailImageSrc || post.imageSrc;

  return (
    <article className={cn("section-container px-4 sm:px-6 lg:px-8 py-10 md:py-16", className)}>
      {/* Breadcrumb Trail */}
      <Breadcrumb className="mb-6">
        <BreadcrumbList className="text-xs uppercase tracking-wider font-semibold text-muted-foreground">
          <BreadcrumbItem>
            <BreadcrumbLink asChild>
              <Link href="/" className="hover:text-foreground">Home</Link>
            </BreadcrumbLink>
          </BreadcrumbItem>
          <BreadcrumbSeparator>/</BreadcrumbSeparator>
          <BreadcrumbItem>
            <BreadcrumbLink asChild>
              <Link href="/news" className="hover:text-foreground">News</Link>
            </BreadcrumbLink>
          </BreadcrumbItem>
          <BreadcrumbSeparator>/</BreadcrumbSeparator>
          <BreadcrumbItem>
            <BreadcrumbPage className="line-clamp-1 font-bold text-foreground">Article</BreadcrumbPage>
          </BreadcrumbItem>
        </BreadcrumbList>
      </Breadcrumb>

      {/* Category Badge */}
      <Badge
        variant="secondary"
        className="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wider bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400 border-none mb-4"
      >
        {post.category}
      </Badge>

      {/* Article Headline */}
      <h1 className="text-3xl sm:text-4xl md:text-5xl font-black tracking-tight text-foreground leading-[1.15] max-w-[1200px]">
        {post.title}
      </h1>

      {/* Author & Publishing Metadata */}
      <div className="mt-5 flex items-center gap-3 text-xs sm:text-sm text-muted-foreground">
        {post.author.avatar && (
          <Image
            src={post.author.avatar}
            alt={post.author.name}
            width={24}
            height={24}
            className="rounded-full object-cover"
          />
        )}
        <span className="font-semibold text-foreground">{post.author.name}</span>
        <span>•</span>
        <span>{post.date}</span>
        <span>•</span>
        <span>{post.readTime}</span>
      </div>

      {/* Hero Image matching Figma node 1039:2534 (1720x640) */}
      <div className="relative mt-8 aspect-16/9 sm:aspect-21/9 lg:aspect-[1720/640] w-full rounded-2xl sm:rounded-3xl overflow-hidden bg-muted shadow-sm">
        <Image
          src={heroImage}
          alt={post.title}
          fill
          className="object-cover"
          sizes="(max-width: 1720px) 100vw, 1720px"
          priority
        />
      </div>

      {/* Caption under Image */}
      {post.caption && (
        <p className="mt-3 text-xs text-muted-foreground leading-relaxed max-w-[1200px]">
          {post.caption}
        </p>
      )}

      {/* Article Body Content (Single HTML String from CMS) matching Figma width */}
      {post.content ? (
        <div
          className={cn(
            "article-body text-foreground/90 mt-8 max-w-[1200px]",
            "[&_h2]:text-xl sm:[&_h2]:text-2xl [&_h2]:font-bold [&_h2]:tracking-tight [&_h2]:text-foreground [&_h2]:mt-8 [&_h2]:mb-3 [&_h2:first-child]:mt-0",
            "[&_h3]:text-lg [&_h3]:font-semibold [&_h3]:text-foreground [&_h3]:mt-6 [&_h3]:mb-2",
            "[&_p]:text-sm sm:[&_p]:text-base [&_p]:text-muted-foreground [&_p]:leading-relaxed [&_p]:mb-4",
            "[&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_ul]:mb-4 [&_ul]:text-sm sm:[&_ul]:text-base [&_ul]:text-muted-foreground",
            "[&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-2 [&_ol]:mb-4 [&_ol]:text-sm sm:[&_ol]:text-base [&_ol]:text-muted-foreground",
            "[&_li]:leading-relaxed",
            "[&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4 [&_a]:hover:text-primary/80",
            "[&_strong]:font-semibold [&_strong]:text-foreground",
            "[&_blockquote]:border-l-4 [&_blockquote]:border-primary/40 [&_blockquote]:pl-4 [&_blockquote]:italic [&_blockquote]:my-4"
          )}
        >
          {parseSafeHtml(post.content)}
        </div>
      ) : (
        <p className="mt-8 text-sm sm:text-base text-muted-foreground leading-relaxed">
          {post.excerpt}
        </p>
      )}

      {/* Related Articles Section (Figma node 1039:2512 bottom) */}
      {relatedPosts && relatedPosts.length > 0 && (
        <section className="mt-16 sm:mt-20 pt-12 sm:pt-16 border-t border-border">
          <h2 className="text-xl sm:text-2xl font-bold tracking-tight text-foreground mb-8">
            Related Articles
          </h2>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
            {relatedPosts.map((item) => (
              <PostCard key={item.slug} post={item} />
            ))}
          </div>
        </section>
      )}
    </article>
  );
}
