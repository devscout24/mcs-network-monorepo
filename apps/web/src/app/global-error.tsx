"use client";

import { useEffect } from "react";
import "./globals.css";
import { ErrorView } from "@/components/common/error-view";

export interface GlobalErrorProps {
  error: Error & { digest?: string };
  reset: () => void;
}

/**
 * Top-level global error boundary for fatal root-level exceptions.
 */
export default function GlobalError({ error, reset }: GlobalErrorProps) {
  useEffect(() => {
    console.error("Global application fatal error:", error);
  }, [error]);

  return (
    <html lang="en" className="h-full antialiased font-sans">
      <body className="min-h-full flex flex-col bg-background text-foreground" suppressHydrationWarning>
        <main className="flex-1 flex flex-col items-center justify-center">
          <ErrorView error={error} reset={reset} />
        </main>
      </body>
    </html>
  );
}
