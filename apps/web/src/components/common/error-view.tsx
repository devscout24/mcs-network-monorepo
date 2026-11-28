"use client";

import Link from "next/link";
import { AlertTriangle, RotateCcw, Home, MessageSquare } from "lucide-react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import type { ErrorContent } from "@/interface/error";
import { ERROR_CONTENT } from "@/constants/error";

/**
 * Props for the {@link ErrorView} component.
 */
export interface ErrorViewProps {
  /** Dynamic CMS content payload for the error screen. */
  content?: ErrorContent;
  /** The captured runtime error object (optional). */
  error?: Error & { digest?: string };
  /** Function to attempt recovery by re-rendering the segment. */
  reset?: () => void;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that renders a standardized error screen with recovery actions.
 * Adheres to the CMS data-driven guidelines and MCS Network brand identity.
 */
export function ErrorView({
  content = ERROR_CONTENT,
  error,
  reset,
  className,
}: ErrorViewProps) {
  return (
    <section
      className={cn(
        "w-full flex-1 flex flex-col justify-center items-center py-16 sm:py-20 lg:py-24 bg-background",
        className
      )}
    >
      <div className="max-w-2xl w-full mx-auto px-4 sm:px-6 lg:px-8 text-center flex flex-col items-center">
        {/* Visual Icon */}
        <div className="relative mb-6">
          <div className="flex h-20 w-20 sm:h-24 sm:w-24 items-center justify-center rounded-3xl bg-amber-500/10 text-amber-600 dark:text-amber-500 border border-amber-500/20 shadow-sm">
            <AlertTriangle className="h-10 w-10 sm:h-12 sm:w-12 stroke-[1.75]" aria-hidden="true" />
          </div>
          {content.statusCode && (
            <span className="absolute -bottom-2 -right-2 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-secondary text-white border-2 border-background shadow-xs">
              {content.statusCode}
            </span>
          )}
        </div>

        {/* Tag / Eyebrow */}
        <span className="text-xs font-bold uppercase tracking-widest text-amber-600 dark:text-amber-500">
          {content.tag}
        </span>

        {/* Headline */}
        <h1 className="mt-3 text-3xl sm:text-4xl md:text-5xl font-black tracking-tight text-foreground leading-tight">
          {content.title}
        </h1>

        {/* Description */}
        <p className="mt-4 max-w-lg text-sm sm:text-base md:text-lg text-muted-foreground leading-relaxed">
          {content.description}
        </p>

        {/* Optional Error Digest Badge for Diagnostics */}
        {error?.digest && (
          <div className="mt-4 inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-muted border border-border text-[11px] font-mono text-muted-foreground">
            <span>Error Reference:</span>
            <span className="font-semibold text-foreground">{error.digest}</span>
          </div>
        )}

        {/* Action Buttons */}
        <div className="mt-8 flex flex-wrap items-center justify-center gap-3 sm:gap-4">
          {reset && (
            <Button
              type="button"
              onClick={() => reset()}
              className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-7 h-11 text-xs uppercase tracking-wider shadow-sm inline-flex items-center gap-2"
            >
              <RotateCcw className="h-4 w-4" aria-hidden="true" />
              <span>{content.retryLabel}</span>
            </Button>
          )}

          <Button
            asChild
            variant="outline"
            className="rounded-full border-border hover:bg-muted font-semibold px-7 h-11 text-xs uppercase tracking-wider"
          >
            <Link href={content.primaryAction.href} className="inline-flex items-center gap-2">
              <Home className="h-4 w-4" aria-hidden="true" />
              <span>{content.primaryAction.label}</span>
            </Link>
          </Button>
        </div>

        {/* Help Desk Footer Note */}
        {content.helpText && (
          <div className="mt-12 w-full pt-8 border-t border-border/80 text-xs text-muted-foreground flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-3">
            <span>{content.helpText}</span>
            {content.supportHref && content.supportLabel && (
              <Link
                href={content.supportHref}
                className="inline-flex items-center gap-1 font-semibold text-primary hover:underline"
              >
                <MessageSquare className="h-3.5 w-3.5" />
                <span>{content.supportLabel}</span>
              </Link>
            )}
          </div>
        )}
      </div>
    </section>
  );
}
