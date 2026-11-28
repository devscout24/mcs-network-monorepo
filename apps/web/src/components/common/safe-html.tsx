import { type HTMLAttributes } from "react";
import { parseSafeHtml } from "@/lib/html-parser";
import { cn } from "@/lib/utils";
import type { HTMLReactParserOptions } from "html-react-parser";

export interface SafeHtmlProps extends HTMLAttributes<HTMLDivElement> {
  /** Raw or CMS HTML content to safely sanitize and render. */
  html: string;
  /** Optional options passed to html-react-parser for custom replacements. */
  parserOptions?: HTMLReactParserOptions;
  /** Whether to render as an unstyled React fragment without wrapping div. Default is false. */
  asFragment?: boolean;
}

/**
 * Renders sanitized HTML strings into safe React Virtual DOM elements
 * using DOMPurify and html-react-parser. Completely avoids `dangerouslySetInnerHTML`.
 */
export function SafeHtml({
  html,
  className,
  parserOptions,
  asFragment = false,
  ...props
}: SafeHtmlProps) {
  const content = parseSafeHtml(html, parserOptions);

  if (asFragment) {
    return <>{content}</>;
  }

  return (
    <div className={cn(className)} {...props}>
      {content}
    </div>
  );
}
