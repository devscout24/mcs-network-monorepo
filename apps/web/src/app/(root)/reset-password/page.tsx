import { Suspense } from "react";
import type { Metadata } from "next";
import Script from "next/script";
import { BenefitsPanel } from "@/components/engineer/benefits-panel";
import { ResetPasswordCard } from "@/components/engineer/reset-password-card";
import { SET_PASSWORD_PANEL } from "@/constants/engineer";

export const metadata: Metadata = {
  title: "Set Your New Password | MCS Network",
  description:
    "Set a new password for your MCS Network certified engineer account.",
  alternates: {
    canonical: "/reset-password",
  },
  openGraph: {
    title: "Set Your New Password | MCS Network",
    description:
      "Set a new password for your MCS Network certified engineer account.",
    url: "https://mcsnetwork.co.uk/reset-password",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

/**
 * Dedicated Reset Password page for engineers accessing a valid password reset token link.
 */
export default function ResetPasswordPage() {
  const schema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: "Reset Password",
    description: "Password reset for MCS Network certified engineers.",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="reset-password-schema" type="application/ld+json">
        {JSON.stringify(schema)}
      </Script>
      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center">
        <section className="w-full py-12 sm:py-16 lg:py-24">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-start">
              {/* Left Column: Welcome & Portal Benefits */}
              <div className="pt-2 lg:pt-4">
                <BenefitsPanel content={SET_PASSWORD_PANEL} />
              </div>

              {/* Right Column: Reset Password Card */}
              <div>
                <Suspense
                  fallback={
                    <div className="rounded-2xl sm:rounded-3xl bg-card border border-border/80 p-8 text-center text-muted-foreground animate-pulse text-sm">
                      Loading password reset form...
                    </div>
                  }
                >
                  <ResetPasswordCard />
                </Suspense>
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}

