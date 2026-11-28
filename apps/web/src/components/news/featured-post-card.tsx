import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { FEATURED_POST } from "@/constants/news";
import type { BlogPost } from "@/interface/news";

/**
 * Props for the {@link FeaturedPostCard} component.
 */
export interface FeaturedPostCardProps {
  /** Post data object. Defaults to {@link FEATURED_POST}. */
  post?: BlogPost;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the prominent featured article banner on the News page.
 * Implements Figma node 835:73:
 * - Fixed desktop height (lg:h-[480px]) with 50/50 split
 * - Left image filling 100% of card height with object-cover
 * - Right content vertically centered with exact typography and spacing
 */
export function FeaturedPostCard({
  post = FEATURED_POST,
  className,
}: FeaturedPostCardProps) {
  return (
    <article
      className={cn(
        "group relative overflow-hidden rounded-3xl bg-card border border-border/80 shadow-xs hover:shadow-md transition-all duration-300",
        "flex flex-col lg:flex-row items-stretch lg:h-[480px]",
        className
      )}
    >
      {/* Left Column: Image filling 50% width and full height of card on desktop */}
      <div className="relative w-full lg:w-1/2 h-[240px] sm:h-[280px] lg:h-full shrink-0 bg-muted overflow-hidden">
        <Image
          src={post.imageSrc}
          alt={post.title}
          fill
          className="object-cover transition-transform duration-500 group-hover:scale-105"
          sizes="(max-width: 1024px) 100vw, 50vw"
          priority
        />
      </div>

      {/* Right Column: Vertically centered content matching Figma node 835:73 */}
      <div className="flex flex-1 flex-col justify-center items-start p-6 sm:p-8 lg:p-10 xl:p-12">
        <span className="rounded-full px-2.5 py-0.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400 mb-3">
          {post.category}
        </span>

        <h2 className="text-xl sm:text-2xl lg:text-[28px] font-extrabold tracking-tight text-foreground group-hover:text-primary transition-colors leading-snug">
          <Link href={`/news/${post.slug}`} className="focus:outline-hidden">
            {post.title}
          </Link>
        </h2>

        <p className="mt-2.5 text-xs sm:text-sm text-muted-foreground leading-relaxed line-clamp-3">
          {post.excerpt}
        </p>

        <div className="mt-4 sm:mt-5 flex items-center gap-2 text-xs text-muted-foreground">
          {post.author.avatar && (
            <Image
              src={post.author.avatar}
              alt={post.author.name}
              width={20}
              height={20}
              className="rounded-full object-cover"
            />
          )}
          <span className="font-semibold text-foreground">
            {post.author.name}
          </span>
          <span>•</span>
          <span>{post.date}</span>
          <span>•</span>
          <span>{post.readTime}</span>
        </div>
      </div>
    </article>
  );
}
