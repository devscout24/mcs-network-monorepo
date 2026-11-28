"use client";

import { useEffect } from "react";
import { ErrorView } from "@/components/common/error-view";
import { logger } from "@/lib/logger";

export interface RootErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Runtime error boundary page for the (root) route group.
 * Captures unexpected errors, logs diagnostics, and provides recovery action.
 */
export default function RootError({ error, reset }: RootErrorProps) {
  useEffect(() => {
    // Log the error to error reporting service
    logger.error("Root application error:", error);
  }, [error]);

  return <ErrorView error={error} reset={reset} />;
}
