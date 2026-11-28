import { cn } from "@/lib/utils";
import { Badge } from "@/components/ui/badge";

/**
 * Props for the {@link PageHeader} component.
 */
export interface PageHeaderProps {
  /** Small category/eyebrow tag (e.g., "OUR SERVICES", "GET IN TOUCH", "ABOUT US"). */
  tag?: string;
  /** Primary page title. */
  title: string;
  /** Explanatory subtitle or description paragraph. */
  description?: string;
  /** Optional additional class names. */
  className?: string;
}

/**
 * Server component that renders the top header for inner pages.
 * Displays a badge tag, large title, and descriptive subtitle.
 */
export function PageHeader({
  tag,
  tag: tagProp,
  title,
  description,
  className,
}: PageHeaderProps) {
  const displayTag = tag || tagProp;

  return (
    <section
      className={cn(
        "relative py-12 md:py-16 text-center flex flex-col items-center justify-center px-4 sm:px-6 lg:px-8",
        className
      )}
    >
      {displayTag && (
        <Badge
          variant="secondary"
          className="mb-4 rounded-full px-3.5 py-1 text-xs font-semibold tracking-wider uppercase bg-primary/10 text-primary border-none"
        >
          {displayTag}
        </Badge>
      )}
      <h1 className="text-3xl sm:text-4xl md:text-5xl font-extrabold tracking-tight text-foreground max-w-4xl">
        {title}
      </h1>
      {description && (
        <p className="mt-4 text-sm sm:text-base md:text-lg text-muted-foreground max-w-2xl leading-relaxed">
          {description}
        </p>
      )}
    </section>
  );
}
