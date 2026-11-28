import type { Metadata } from "next";
import Script from "next/script";
import { SplitLayout } from "@/components/common/split-layout";
import { ChecklistItem } from "@/components/common/checklist-item";
import { ReviewFormCard } from "@/components/review/review-form-card";
import { REVIEW_PAGE_PANEL, REVIEW_FORM_CONFIG } from "@/constants/review";
import { reviewsService } from "@/lib/api/services/reviews.service";

export const metadata: Metadata = {
  title: "Leave a Review | MCS Network",
  description:
    "Share your feedback for your recent motorhome or caravan service. Your review helps maintain high standards and helps other owners find trusted engineers.",
  alternates: {
    canonical: "/review",
  },
  openGraph: {
    title: "Leave a Review | MCS Network",
    description:
      "Share your feedback for your recent motorhome or caravan service with MCS Network.",
    url: "https://mcsnetwork.co.uk/review",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

interface ReviewPageProps {
  searchParams: Promise<{
    token?: string;
  }>;
}

/**
 * Leave a Review Page for MCS Network.
 * Supports token-based verified reviews and general customer feedback submission.
 */
export default async function ReviewPage({ searchParams }: ReviewPageProps) {
  const resolvedParams = await searchParams;
  const token = resolvedParams.token;

  let verifiedContext = null;
  if (token) {
    verifiedContext = await reviewsService.verifyReviewToken(token);
  }

  const jobTitle = verifiedContext
    ? `${verifiedContext.booking.service_name} with ${verifiedContext.engineer.name}`
    : REVIEW_FORM_CONFIG.jobTitle;

  const jobDetails = verifiedContext
    ? `Completed ${verifiedContext.booking.completed_date} • ${verifiedContext.booking.vehicle} • Ref #${verifiedContext.booking.reference}`
    : REVIEW_FORM_CONFIG.jobDetails;

  const engineerName = verifiedContext?.engineer?.name;

  const reviewSchema = {
    "@context": "https://schema.org",
    "@type": "WebPage",
    name: "Customer Review Submission",
    description: REVIEW_PAGE_PANEL.description,
    provider: {
      "@type": "Organization",
      name: "MCS Network",
      url: "https://mcsnetwork.co.uk",
    },
  };

  return (
    <>
      <Script id="review-submission-schema" type="application/ld+json">
        {JSON.stringify(reviewSchema)}
      </Script>

      <main className="w-full bg-background min-h-[calc(100vh-5rem-400px)] flex items-center">
        <SplitLayout
          ratio="5-7"
          align="start"
          className="w-full max-w-6xl py-12 lg:py-20"
          left={
            <div className="flex flex-col gap-6 pt-2 lg:pt-4">
              {/* Category Tag */}
              <span className="inline-block w-fit text-[11px] font-bold uppercase tracking-widest text-primary bg-primary/10 px-3.5 py-1 rounded-full border border-primary/20">
                {REVIEW_PAGE_PANEL.tag}
              </span>

              {/* Headline */}
              <h1 className="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-foreground leading-[1.15]">
                {REVIEW_PAGE_PANEL.title}
              </h1>

              {/* Description */}
              <p className="text-sm sm:text-base text-muted-foreground leading-relaxed">
                {REVIEW_PAGE_PANEL.description}
              </p>

              {/* Benefit Checklist */}
              <div className="flex flex-col gap-3.5 pt-2">
                {REVIEW_PAGE_PANEL.checklist.map((item, index) => (
                  <ChecklistItem key={index} label={item} />
                ))}
              </div>

              {/* Trust Badge */}
              <div className="mt-4 p-4 rounded-2xl bg-muted/40 border border-border/80 flex items-center gap-3">
                <div className="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-sm">
                  ★
                </div>
                <div className="text-xs text-muted-foreground">
                  <strong className="text-foreground block">Verified Job Completions Only</strong>
                  Customer reviews directly update engineer ratings across our national network.
                </div>
              </div>
            </div>
          }
          right={
            <ReviewFormCard
              jobTitle={jobTitle}
              jobDetails={jobDetails}
              token={token}
              engineerName={engineerName}
              successRedirectHref="/review/confirmation"
            />
          }
        />
      </main>
    </>
  );
}
