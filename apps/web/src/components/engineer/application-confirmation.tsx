import Link from "next/link";
import { Check } from "lucide-react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import type { ApplicationConfirmationConfig } from "@/interface/engineer";
import { APPLICATION_CONFIRMATION } from "@/constants/engineer";

/**
 * Props for the {@link ApplicationConfirmation} component.
 */
export interface ApplicationConfirmationProps {
  /** Structured confirmation copy from CMS. Defaults to {@link APPLICATION_CONFIRMATION}. */
  content?: ApplicationConfirmationConfig;
  /** Optional custom class name. */
  className?: string;
}

/**
 * Server component that renders the application received confirmation screen.
 * Implements Figma node 517:7079 with success icon badge, headline, description,
 * informational note callout, and return navigation.
 */
export function ApplicationConfirmation({
  content = APPLICATION_CONFIRMATION,
  className,
}: ApplicationConfirmationProps) {
  return (
    <div
      className={cn(
        "w-full flex flex-col items-center justify-center text-center max-w-xl mx-auto py-16 sm:py-24 lg:py-32 px-4",
        className
      )}
    >
      {/* 56x56 Success Icon Badge */}
      <div
        className="h-14 w-14 rounded-full bg-emerald-100/70 text-emerald-600 flex items-center justify-center mb-6 shadow-xs"
        aria-hidden="true"
      >
        <Check className="h-6 w-6 stroke-[2.5]" />
      </div>

      {/* Primary Headline */}
      <h1 className="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-foreground mb-3">
        {content.title}
      </h1>

      {/* Description */}
      <p className="text-sm sm:text-base text-muted-foreground leading-relaxed max-w-md mx-auto mb-8">
        {content.description}
      </p>

      {/* Informational Callout Box */}
      <div className="w-full bg-slate-50/80 border border-slate-200/60 rounded-xl sm:rounded-2xl p-4 sm:p-5 text-center text-xs sm:text-sm text-muted-foreground leading-relaxed">
        {content.note}
      </div>

      {/* Optional Return Action */}
      {content.buttonText && content.buttonHref && (
        <div className="mt-8">
          <Button
            asChild
            className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-8 py-3 h-11 text-xs uppercase tracking-wider shadow-sm transition-all"
          >
            <Link href={content.buttonHref}>{content.buttonText}</Link>
          </Button>
        </div>
      )}
    </div>
  );
}
