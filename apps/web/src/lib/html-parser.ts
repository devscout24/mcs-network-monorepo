import DOMPurify from "dompurify";
import parse, { type HTMLReactParserOptions } from "html-react-parser";
import { logger } from "./logger";

/**
 * Cached DOMPurify instance for server-side execution (Node.js/SSR).
 */
let serverPurify: ReturnType<typeof DOMPurify> | null = null;

/**
 * Sanitizes an untrusted or raw HTML string using DOMPurify.
 * Works seamlessly in both browser and server (SSR/Node) environments.
 *
 * @param dirtyHtml - The raw HTML string to sanitize.
 * @returns The sanitized, safe HTML string.
 */
export function sanitizeHtml(dirtyHtml: string): string {
  if (!dirtyHtml || typeof dirtyHtml !== "string") {
    return "";
  }

  // Browser environment: DOMPurify uses the native window
  if (typeof window !== "undefined") {
    return DOMPurify.sanitize(dirtyHtml);
  }

  // Server-side environment: Initialize DOMPurify with JSDOM window
  try {
    if (!serverPurify) {
      // Lazy-load JSDOM on the server to keep client bundles lean
      // eslint-disable-next-line @typescript-eslint/no-require-imports
      const { JSDOM } = require("jsdom");
      serverPurify = DOMPurify(
        new JSDOM("").window as unknown as Parameters<typeof DOMPurify>[0]
      );
    }
    return serverPurify.sanitize(dirtyHtml);
  } catch (error) {
    logger.error("Failed to sanitize HTML on server with JSDOM", error);
    // Fallback: strip dangerous tags like script/iframe via basic safety regex
    return dirtyHtml
      .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, "")
      .replace(/<iframe\b[^<]*(?:(?!<\/iframe>)<[^<]*)*<\/iframe>/gi, "");
  }
}

/**
 * Sanitizes HTML using DOMPurify and parses it into React Virtual DOM elements
 * using html-react-parser, completely replacing the need for dangerouslySetInnerHTML.
 *
 * @param dirtyHtml - The raw HTML string to sanitize and parse.
 * @param options - Optional custom html-react-parser options (e.g. tag replacements).
 * @returns React elements or string/null.
 */
export function parseSafeHtml(
  dirtyHtml: string,
  options?: HTMLReactParserOptions
) {
  const cleanHtml = sanitizeHtml(dirtyHtml);
  return parse(cleanHtml, options);
}
