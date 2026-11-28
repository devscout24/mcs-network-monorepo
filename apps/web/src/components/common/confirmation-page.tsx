import Link from "next/link";
import { CheckCircle2 } from "lucide-react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";

/**
 * Props for the {@link ConfirmationPage} component.
 */
export interface ConfirmationPageProps {
  /** Main confirmation heading. */
  title: string;
  /** Primary descriptive message. */
  description: string;
  /** Optional informational notice box text. */
  note?: string;
  /** Optional button label. */
  buttonText?: string;
  /** Optional button destination href. Defaults to "/". */
  buttonHref?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders a standardized success confirmation state.
 * Used for Application Received and Review Submitted confirmation screens.
 */
export function ConfirmationPage({
  title,
  description,
  note,
  buttonText,
  buttonHref = "/",
  className,
}: ConfirmationPageProps) {
  return (
    <div
      className={cn(
        "flex min-h-[60vh] flex-col items-center justify-center px-4 sm:px-6 lg:px-8 py-16 text-center",
        className
      )}
    >
      <div className="max-w-xl mx-auto flex flex-col items-center">
        {/* Success Icon */}
        <div className="flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 text-primary mb-6">
          <CheckCircle2 className="h-8 w-8 text-emerald-600" aria-hidden="true" />
        </div>

        {/* Heading */}
        <h1 className="text-3xl sm:text-4xl font-extrabold tracking-tight text-foreground">
          {title}
        </h1>

        {/* Description */}
        <p className="mt-4 text-base sm:text-lg text-muted-foreground leading-relaxed">
          {description}
        </p>

        {/* Info Note Box */}
        {note && (
          <div className="mt-8 w-full rounded-2xl bg-muted/60 border border-border p-5 text-sm text-muted-foreground leading-relaxed">
            {note}
          </div>
        )}

        {/* Optional Action Button */}
        {buttonText && (
          <div className="mt-8">
            <Button
              asChild
              className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-8 py-2.5 h-11 text-xs uppercase tracking-wider"
            >
              <Link href={buttonHref}>{buttonText}</Link>
            </Button>
          </div>
        )}
      </div>
    </div>
  );
}
