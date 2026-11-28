import { cn } from "@/lib/utils";

/**
 * Props for the {@link LegalHeader} component.
 */
export interface LegalHeaderProps {
  /** Eyebrow tag or category (e.g. "LEGAL"). */
  tag?: string;
  /** Main legal document title (e.g. "Terms & Services"). */
  title: string;
  /** Explanatory subtitle. */
  subtitle: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the centered header banner for legal pages.
 * Displays category tag, large heading, and explanatory subtitle matching Figma.
 */
export function LegalHeader({
  tag = "LEGAL",
  title,
  subtitle,
  className,
}: LegalHeaderProps) {
  return (
    <header
      className={cn(
        "w-full text-center pt-10 sm:pt-14 md:pt-16 pb-6 sm:pb-8 px-4 sm:px-6 lg:px-8",
        className
      )}
    >
      <div className="mx-auto max-w-3xl flex flex-col items-center">
        {tag && (
          <span className="text-xs font-bold tracking-widest text-primary uppercase mb-2 sm:mb-3">
            {tag}
          </span>
        )}
        <h1 className="text-3xl sm:text-4xl md:text-5xl font-extrabold tracking-tight text-foreground">
          {title}
        </h1>
        <p className="mt-3 text-sm sm:text-base text-muted-foreground max-w-xl leading-relaxed">
          {subtitle}
        </p>
      </div>
    </header>
  );
}
