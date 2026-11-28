import type { Metadata } from "next";
import Script from "next/script";
import { BenefitsPanel } from "@/components/engineer/benefits-panel";
import { ForgotPasswordCard } from "@/components/engineer/forgot-password-card";
import { SET_PASSWORD_PANEL } from "@/constants/engineer";

export const metadata: Metadata = {
  title: "Forgot Your Password | MCS Network",
  description:
    "Request password reset instructions for your MCS Network engineer account.",
  alternates: {
    canonical: "/forgot-password",
  },
  openGraph: {
    title: "Forgot Your Password | MCS Network",
    description:
      "Request password reset instructions for your MCS Network engineer account.",
    url: "https://mcsnetwork.co.uk/forgot-password",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

/**
 * Forgot Password route allowing engineers to request a reset link via email.
 */
export default function ForgotPasswordPage() {
  const schema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: "Forgot Password",
    description: "Password reset request for MCS Network certified engineers.",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="forgot-password-schema" type="application/ld+json">
        {JSON.stringify(schema)}
      </Script>
      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center">
        <section className="w-full py-12 sm:py-16 lg:py-24">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-start">
              {/* Left Column: Welcome & Features */}
              <div className="pt-2 lg:pt-4">
                <BenefitsPanel content={SET_PASSWORD_PANEL} />
              </div>

              {/* Right Column: Forgot Password Card */}
              <div>
                <ForgotPasswordCard />
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
