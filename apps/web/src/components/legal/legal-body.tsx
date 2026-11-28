import { cn } from "@/lib/utils";
import type { LegalDocument } from "@/interface/legal";
import { parseSafeHtml } from "@/lib/html-parser";

/**
 * Props for the {@link LegalBody} component.
 */
export interface LegalBodyProps {
  /** Legal document containing lastUpdated and bodyHtml string. */
  document: LegalDocument;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the body content of legal documents.
 * Renders the entire body content in one place from an HTML string,
 * adhering to Figma typography and spacing.
 */
export function LegalBody({ document, className }: LegalBodyProps) {
  return (
    <div
      className={cn(
        "mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 pb-20 md:pb-28",
        className
      )}
    >
      {/* Last Updated Timestamp */}
      {document.lastUpdated && (
        <p className="text-xs text-muted-foreground/80 mb-6 sm:mb-8">
          {document.lastUpdated}
        </p>
      )}

      {/* Whole body content rendered in one place from HTML string */}
      <div
        className={cn(
          "legal-content text-foreground",
          // Heading 2 styles (numbered sections in Figma)
          "[&_h2]:text-base [&_h2]:sm:text-lg [&_h2]:font-bold [&_h2]:tracking-tight [&_h2]:text-foreground [&_h2]:mt-7 [&_h2]:mb-2 [&_h2:first-child]:mt-0",
          // Heading 3 styles
          "[&_h3]:text-sm [&_h3]:sm:text-base [&_h3]:font-semibold [&_h3]:text-foreground [&_h3]:mt-5 [&_h3]:mb-1.5",
          // Paragraph styles
          "[&_p]:text-sm [&_p]:sm:text-base [&_p]:text-muted-foreground [&_p]:leading-relaxed [&_p]:mb-4",
          // Lists styles
          "[&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_ul]:mb-4 [&_ul]:text-sm [&_ul]:sm:text-base [&_ul]:text-muted-foreground",
          "[&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-2 [&_ol]:mb-4 [&_ol]:text-sm [&_ol]:sm:text-base [&_ol]:text-muted-foreground",
          "[&_li]:leading-relaxed",
          // Links & inline formatting
          "[&_a]:text-primary [&_a]:underline [&_a]:underline-offset-4 [&_a]:hover:text-primary/80",
          "[&_strong]:font-semibold [&_strong]:text-foreground"
        )}
      >
        {parseSafeHtml(document.bodyHtml)}
      </div>
    </div>
  );
}
