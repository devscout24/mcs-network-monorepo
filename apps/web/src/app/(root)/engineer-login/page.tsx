import type { Metadata } from "next";
import Script from "next/script";
import { BenefitsPanel } from "@/components/engineer/benefits-panel";
import { LoginCard } from "@/components/engineer/login-card";
import {
  ENGINEER_LOGIN_PANEL,
  ENGINEER_LOGIN_FORM,
} from "@/constants/engineer";

export const metadata: Metadata = {
  title: "Engineer Login | MCS Network",
  description:
    "Log in to your MCS Network engineer account to view assigned jobs, manage your diary, and track your earnings across the UK.",
  alternates: {
    canonical: "/engineer-login",
  },
  openGraph: {
    title: "Engineer Login | MCS Network",
    description:
      "Log in to your MCS Network engineer account to view assigned jobs, manage your diary, and track your earnings.",
    url: "https://mcsnetwork.co.uk/engineer-login",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

/**
 * Engineer Login Page implementing Figma node 589:67.
 * Two-column responsive layout:
 * - Left column: BenefitsPanel with category tag, headline, description, and daily workflow checklist
 * - Right column: LoginCard with email, password, forgot-password link, and login action
 */
export default function EngineerLoginPage() {
  const loginSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: "Engineer Login",
    description:
      "Log in to your MCS Network engineer account to access jobs, diary, and earnings.",
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="engineer-login-schema" type="application/ld+json">
        {JSON.stringify(loginSchema)}
      </Script>
      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center">
        <section className="w-full py-12 sm:py-16 lg:py-24">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto">
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-start">
              {/* Left Column: Information & Workflow Benefits (Figma node 589:67 left) */}
              <div className="pt-2 lg:pt-4">
                <BenefitsPanel content={ENGINEER_LOGIN_PANEL} />
              </div>

              {/* Right Column: Engineer Login Form Card (Figma node 589:67 right) */}
              <div>
                <LoginCard content={ENGINEER_LOGIN_FORM} />
              </div>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
