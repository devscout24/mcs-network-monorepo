import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import type { BlogPost } from "@/interface/news";

/**
 * Props for the {@link PostCard} component.
 */
export interface PostCardProps {
  /** Post data object. */
  post: BlogPost;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders a standard vertical blog post card.
 * Displays 2:1 header photo with rounded-t-2xl, plain green category text,
 * title, excerpt, and avatar with date/readTime metadata matching Figma node 817:79.
 */
export function PostCard({ post, className }: PostCardProps) {
  return (
    <article
      className={cn(
        "group flex flex-col justify-between overflow-hidden rounded-2xl bg-card border border-border/70 shadow-xs hover:shadow-md transition-all duration-300",
        className
      )}
    >
      {/* Top Media: 2:1 aspect ratio with clean top rounded corners matching Figma */}
      <div className="relative aspect-[2/1] w-full overflow-hidden bg-muted rounded-t-2xl">
        <Image
          src={post.imageSrc}
          alt={post.title}
          fill
          className="object-cover transition-transform duration-500 group-hover:scale-105"
          sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
        />
      </div>

      {/* Content Body */}
      <div className="flex flex-1 flex-col justify-between p-4 sm:p-5">
        <div className="flex flex-col items-start">
          {/* Plain green category label matching Figma */}
          <span className="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-primary">
            {post.category}
          </span>

          <h3 className="mt-1.5 text-sm sm:text-base font-bold tracking-tight text-foreground group-hover:text-primary transition-colors leading-snug line-clamp-2">
            <Link href={`/news/${post.slug}`} className="focus:outline-hidden">
              {post.title}
            </Link>
          </h3>

          <p className="mt-1.5 text-xs text-muted-foreground leading-relaxed line-clamp-2">
            {post.excerpt}
          </p>
        </div>

        {/* Author / Date Metadata (no top border line, avatar + date · readTime matching Figma) */}
        <div className="mt-3.5 flex items-center gap-2 text-[11px] text-muted-foreground">
          {post.author.avatar && (
            <Image
              src={post.author.avatar}
              alt={post.author.name}
              width={18}
              height={18}
              className="rounded-full object-cover"
            />
          )}
          <span>{post.date}</span>
          <span>·</span>
          <span>{post.readTime}</span>
        </div>
      </div>
    </article>
  );
}
