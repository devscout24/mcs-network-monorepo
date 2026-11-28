import { Suspense } from "react";
import type { Metadata } from "next";
import Script from "next/script";
import { BenefitsPanel } from "@/components/engineer/benefits-panel";
import { SetPasswordCard } from "@/components/engineer/set-password-card";
import {
  SET_PASSWORD_PANEL,
  SET_PASSWORD_FORM,
} from "@/constants/engineer";

export const metadata: Metadata = {
  title: "Set Your Password | MCS Network",
  description:
    "Set up your password for your new MCS Network engineer account to access your daily jobs, diary, and earnings.",
  alternates: {
    canonical: "/set-password",
  },
  openGraph: {
    title: "Set Your Password | MCS Network",
    description:
      "Finish setting up your MCS Network engineer account by choosing a secure password.",
    url: "https://mcsnetwork.co.uk/set-password",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

/**
 * First-time Set Password Page implementing Figma node 762:12.
 * Two-column responsive layout:
 * - Left column: BenefitsPanel with category tag, headline, description, and checklist
 * - Right column: SetPasswordCard with prefilled email, new password, confirm password, and agreement note
 */
export default function SetPasswordPage() {
  const setPasswordSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: "Set Your Password",
    description:
      "First-time password setup for certified MCS Network engineers.",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="set-password-schema" type="application/ld+json">
        {JSON.stringify(setPasswordSchema)}
      </Script>
      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center">
        <section className="w-full py-12 sm:py-16 lg:py-24">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-start">
              {/* Left Column: Welcome & Portal Features (Figma node 762:12 left) */}
              <div className="pt-2 lg:pt-4">
                <BenefitsPanel content={SET_PASSWORD_PANEL} />
              </div>

              {/* Right Column: First-time Password Setup Card (Figma node 762:12 right) */}
              <div>
                <Suspense
                  fallback={
                    <div className="rounded-2xl sm:rounded-3xl bg-card border border-border/80 p-8 text-center text-muted-foreground animate-pulse text-sm">
                      Loading password setup form...
                    </div>
                  }
                >
                  <SetPasswordCard content={SET_PASSWORD_FORM} />
                </Suspense>
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
