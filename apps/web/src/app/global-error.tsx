"use client";

import { useEffect } from "react";
import { Manrope } from "next/font/google";
import "./globals.css";
import { cn } from "@/lib/utils";
import { ErrorView } from "@/components/common/error-view";

const manrope = Manrope({
  subsets: ["latin"],
  variable: "--font-sans",
  display: "swap",
  weight: ["400", "500", "600", "700", "800"],
});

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
    <html lang="en" className={cn("h-full antialiased font-sans", manrope.variable)}>
      <body className="min-h-full flex flex-col bg-background text-foreground" suppressHydrationWarning>
        <main className="flex-1 flex flex-col items-center justify-center">
          <ErrorView error={error} reset={reset} />
        </main>
      </body>
    </html>
  );
}
