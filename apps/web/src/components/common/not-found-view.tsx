import Link from "next/link";
import { Compass, ArrowRight, Home, HelpCircle } from "lucide-react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import type { NotFoundContent } from "@/interface/error";
import { NOT_FOUND_CONTENT } from "@/constants/error";

/**
 * Props for the {@link NotFoundView} component.
 */
export interface NotFoundViewProps {
  /** Dynamic CMS content payload for the 404 screen. */
  content?: NotFoundContent;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Presentation component for the 404 Not Found screen.
 * Fully CMS-driven, responsive, and styled to match the MCS Network brand.
 */
export function NotFoundView({
  content = NOT_FOUND_CONTENT,
  className,
}: NotFoundViewProps) {
  return (
    <section
      className={cn(
        "w-full flex-1 flex flex-col justify-center items-center py-16 sm:py-20 lg:py-24 bg-background",
        className
      )}
    >
      <div className="max-w-4xl w-full mx-auto px-4 sm:px-6 lg:px-8 text-center flex flex-col items-center">
        {/* Visual Badge / Icon */}
        <div className="relative mb-6">
          <div className="flex h-20 w-20 sm:h-24 sm:w-24 items-center justify-center rounded-3xl bg-primary/10 text-primary border border-primary/20 shadow-sm">
            <Compass className="h-10 w-10 sm:h-12 sm:w-12 stroke-[1.75]" aria-hidden="true" />
          </div>
          {content.statusCode && (
            <span className="absolute -bottom-2 -right-2 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-secondary text-white border-2 border-background shadow-xs">
              {content.statusCode}
            </span>
          )}
        </div>

        {/* Tag / Eyebrow */}
        <span className="text-xs font-bold uppercase tracking-widest text-primary">
          {content.tag}
        </span>

        {/* Headline */}
        <h1 className="mt-3 text-3xl sm:text-4xl md:text-5xl font-black tracking-tight text-foreground leading-tight">
          {content.title}
        </h1>

        {/* Description */}
        <p className="mt-4 max-w-xl text-sm sm:text-base md:text-lg text-muted-foreground leading-relaxed">
          {content.description}
        </p>

        {/* Primary and Secondary Action Buttons */}
        <div className="mt-8 flex flex-wrap items-center justify-center gap-3 sm:gap-4">
          <Button
            asChild
            className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-7 h-11 text-xs uppercase tracking-wider shadow-sm"
          >
            <Link href={content.primaryAction.href} className="inline-flex items-center gap-2">
              <Home className="h-4 w-4" aria-hidden="true" />
              <span>{content.primaryAction.label}</span>
            </Link>
          </Button>

          {content.secondaryAction && (
            <Button
              asChild
              variant="outline"
              className="rounded-full border-border hover:bg-muted font-semibold px-7 h-11 text-xs uppercase tracking-wider"
            >
              <Link href={content.secondaryAction.href} className="inline-flex items-center gap-2">
                <HelpCircle className="h-4 w-4" aria-hidden="true" />
                <span>{content.secondaryAction.label}</span>
              </Link>
            </Button>
          )}
        </div>

        {/* Quick Links Section */}
        {content.quickLinks && content.quickLinks.length > 0 && (
          <div className="mt-16 w-full pt-12 border-t border-border/80 text-left">
            {content.quickLinksHeading && (
              <h2 className="text-xs font-bold uppercase tracking-widest text-muted-foreground mb-6 text-center">
                {content.quickLinksHeading}
              </h2>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {content.quickLinks.map((item) => (
                <Link
                  key={item.href}
                  href={item.href}
                  className="group relative flex flex-col justify-between p-5 rounded-2xl bg-card border border-border/70 hover:border-primary/40 hover:shadow-md transition-all duration-200"
                >
                  <div>
                    <div className="flex items-center justify-between gap-2">
                      <h3 className="font-bold text-sm text-foreground group-hover:text-primary transition-colors">
                        {item.title}
                      </h3>
                      <ArrowRight className="h-3.5 w-3.5 text-muted-foreground group-hover:text-primary group-hover:translate-x-0.5 transition-all" />
                    </div>
                    {item.description && (
                      <p className="mt-1.5 text-xs text-muted-foreground leading-relaxed line-clamp-2">
                        {item.description}
                      </p>
                    )}
                  </div>
                </Link>
              ))}
            </div>
          </div>
        )}
      </div>
    </section>
  );
}
