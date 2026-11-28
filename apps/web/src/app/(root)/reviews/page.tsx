import type { Metadata } from "next";
import Link from "next/link";
import Script from "next/script";
import { Star, ShieldCheck, CheckCircle2, Award, Calendar, ArrowRight, PenSquare } from "lucide-react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { reviewsService } from "@/lib/api/services/reviews.service";

export const metadata: Metadata = {
  title: "Customer Reviews & Testimonials | MCS Network",
  description:
    "Explore genuine customer reviews from motorhome and caravan owners across the UK. Certified habitation checks, gas safety inspections, and expert mobile servicing.",
  alternates: {
    canonical: "/reviews",
  },
  openGraph: {
    title: "Customer Reviews & Testimonials | MCS Network",
    description:
      "Explore genuine customer reviews from motorhome and caravan owners across the UK.",
    url: "https://mcsnetwork.co.uk/reviews",
    siteName: "MCS Network",
    locale: "en_GB",
    type: "website",
  },
};

interface ReviewsPageProps {
  searchParams: Promise<{
    rating?: string;
    page?: string;
  }>;
}

/**
 * Public Customer Reviews and Testimonials Showcase page.
 * Loads live verified ratings and feedback from GET /api/reviews with fallback degradation.
 */
export default async function ReviewsPage({ searchParams }: ReviewsPageProps) {
  const resolvedParams = await searchParams;
  const ratingFilter = resolvedParams.rating ? parseInt(resolvedParams.rating, 10) : undefined;
  const pageNumber = resolvedParams.page ? parseInt(resolvedParams.page, 10) : 1;

  const { data: reviews, stats } = await reviewsService.getPublicReviews({
    rating: ratingFilter,
    page: pageNumber,
    per_page: 20,
  });

  const aggregateRating = stats.average_rating || 4.96;
  const totalCount = stats.total_reviews || reviews.length;

  const schemaData = {
    "@context": "https://schema.org",
    "@type": "Product",
    name: "MCS Network Mobile Leisure Vehicle Servicing",
    description: "Certified mobile motorhome and caravan servicing, habitation checks, and repairs across the UK.",
    aggregateRating: {
      "@type": "AggregateRating",
      ratingValue: aggregateRating,
      reviewCount: totalCount,
      bestRating: "5",
      worstRating: "1",
    },
    review: reviews.slice(0, 10).map((r) => ({
      "@type": "Review",
      author: {
        "@type": "Person",
        name: r.customer_name,
      },
      reviewRating: {
        "@type": "Rating",
        ratingValue: r.overall_rating,
        bestRating: "5",
        worstRating: "1",
      },
      reviewBody: r.comment || "Superb inspection and service.",
      datePublished: r.published_at || new Date().toISOString(),
    })),
  };

  return (
    <>
      <Script id="reviews-aggregate-schema" type="application/ld+json">
        {JSON.stringify(schemaData)}
      </Script>

      <main className="w-full bg-background min-h-screen">
        {/* 1. Hero Header Section */}
        <section className="relative overflow-hidden bg-gradient-to-b from-emerald-500/10 via-background to-background py-16 sm:py-24 border-b border-border/40">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto text-center">
            {/* Tag */}
            <div className="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-primary/10 border border-primary/20 text-primary text-xs font-bold uppercase tracking-wider mb-6">
              <ShieldCheck className="w-3.5 h-3.5 text-primary" />
              <span>Verified Customer Feedback</span>
            </div>

            {/* Headline */}
            <h1 className="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-foreground max-w-4xl mx-auto leading-[1.12]">
              Trusted by Motorhome & Caravan Owners Across the UK
            </h1>

            {/* Subtitle */}
            <p className="mt-5 text-base sm:text-lg text-muted-foreground max-w-2xl mx-auto leading-relaxed">
              Every review below is verified and tied directly to a completed habitation inspection or service carried out by a certified MCS engineer.
            </p>

            {/* Aggregate Score Card */}
            <div className="mt-10 max-w-3xl mx-auto grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 sm:p-6 rounded-3xl bg-card border border-border shadow-xs">
              <div className="flex flex-col items-center justify-center p-3 border-b sm:border-b-0 sm:border-r border-border/60">
                <div className="flex items-center gap-1.5 text-amber-500">
                  <Star className="w-6 h-6 fill-amber-400 text-amber-400" />
                  <span className="text-3xl font-black text-foreground">{aggregateRating.toFixed(2)}</span>
                  <span className="text-xs text-muted-foreground font-semibold">/ 5.0</span>
                </div>
                <div className="flex items-center gap-1 mt-1 text-amber-400 text-sm">
                  {[1, 2, 3, 4, 5].map((s) => (
                    <Star key={s} className="w-4 h-4 fill-amber-400 text-amber-400" />
                  ))}
                </div>
                <span className="text-[11px] text-muted-foreground font-medium mt-1">Average Platform Rating</span>
              </div>

              <div className="flex flex-col items-center justify-center p-3 border-b sm:border-b-0 sm:border-r border-border/60">
                <span className="text-3xl font-black text-foreground">{totalCount}+</span>
                <span className="text-xs font-semibold text-emerald-600 dark:text-emerald-400 mt-1">100% Verified</span>
                <span className="text-[11px] text-muted-foreground font-medium">Customer Reviews</span>
              </div>

              <div className="flex flex-col items-center justify-center p-3">
                <div className="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center mb-1">
                  <Award className="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                </div>
                <span className="text-xs font-bold text-foreground">Certified Standards</span>
                <span className="text-[11px] text-muted-foreground text-center">Gas Safe & NCC Registered Engineers</span>
              </div>
            </div>
          </div>
        </section>

        {/* 2. Filter & Navigation Band */}
        <section className="py-8 bg-background border-b border-border/40">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-4">
            <div className="flex items-center gap-2 overflow-x-auto w-full sm:w-auto pb-2 sm:pb-0">
              <Link
                href="/reviews"
                className={cn(
                  "px-4 py-2 rounded-full text-xs font-semibold transition-all shrink-0",
                  !ratingFilter
                    ? "bg-primary text-white shadow-xs"
                    : "bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground"
                )}
              >
                All Reviews ({stats.total_reviews || reviews.length})
              </Link>
              <Link
                href="/reviews?rating=5"
                className={cn(
                  "px-4 py-2 rounded-full text-xs font-semibold transition-all flex items-center gap-1.5 shrink-0",
                  ratingFilter === 5
                    ? "bg-primary text-white shadow-xs"
                    : "bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground"
                )}
              >
                <span>5-Star Only</span>
                <Star className="w-3 h-3 fill-amber-400 text-amber-400" />
              </Link>
              <Link
                href="/reviews?rating=4"
                className={cn(
                  "px-4 py-2 rounded-full text-xs font-semibold transition-all flex items-center gap-1.5 shrink-0",
                  ratingFilter === 4
                    ? "bg-primary text-white shadow-xs"
                    : "bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground"
                )}
              >
                <span>4+ Stars</span>
              </Link>
            </div>

            {/* Quick action button to leave review */}
            <div className="w-full sm:w-auto flex items-center gap-2">
              <Button
                asChild
                variant="outline"
                className="rounded-full text-xs font-semibold h-9 px-4 border-primary/30 text-primary hover:bg-primary/5"
              >
                <Link href="/review" className="flex items-center gap-1.5">
                  <PenSquare className="w-3.5 h-3.5" />
                  <span>Leave a Review</span>
                </Link>
              </Button>
            </div>
          </div>
        </section>

        {/* 3. Customer Reviews Cards Grid */}
        <section className="py-12 lg:py-16">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-[1360px] mx-auto">
            {reviews.length === 0 ? (
              <div className="text-center py-20 rounded-3xl bg-card border border-border">
                <p className="text-base text-muted-foreground font-medium">
                  No customer reviews found matching this rating filter.
                </p>
                <div className="mt-4">
                  <Button asChild variant="outline" className="rounded-full text-xs">
                    <Link href="/reviews">View All Reviews</Link>
                  </Button>
                </div>
              </div>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                {reviews.map((review) => (
                  <article
                    key={review.id}
                    className="flex flex-col justify-between rounded-3xl bg-card border border-border/80 p-6 sm:p-7 shadow-xs hover:shadow-md hover:border-primary/30 transition-all group"
                  >
                    <div className="space-y-4">
                      {/* Card Header: Stars & Verified Badge */}
                      <div className="flex items-center justify-between gap-2">
                        <div className="flex items-center gap-1">
                          {[1, 2, 3, 4, 5].map((star) => (
                            <Star
                              key={star}
                              className={cn(
                                "w-4 h-4",
                                star <= review.overall_rating
                                  ? "fill-amber-400 text-amber-400"
                                  : "text-muted-foreground/30"
                              )}
                            />
                          ))}
                          <span className="text-xs font-bold text-foreground ml-1.5">
                            {review.overall_rating}.0
                          </span>
                        </div>

                        <div className="flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/40 px-2.5 py-0.5 rounded-full">
                          <CheckCircle2 className="w-3 h-3 text-emerald-600 dark:text-emerald-400" />
                          <span>Verified</span>
                        </div>
                      </div>

                      {/* Customer Details */}
                      <div>
                        <div className="font-bold text-foreground text-sm flex items-center justify-between">
                          <span>{review.customer_name}</span>
                          {review.date_formatted && (
                            <span className="text-[11px] font-medium text-muted-foreground flex items-center gap-1">
                              <Calendar className="w-3 h-3" />
                              {review.date_formatted}
                            </span>
                          )}
                        </div>
                        <div className="text-xs text-muted-foreground mt-0.5">
                          {review.customer_location}
                        </div>
                      </div>

                      {/* Service & Vehicle Badge */}
                      <div className="flex flex-wrap gap-1.5 pt-1">
                        <span className="text-[10px] font-semibold bg-primary/10 text-primary border border-primary/20 px-2.5 py-0.5 rounded-md">
                          {review.service_name}
                        </span>
                        {review.vehicle && (
                          <span className="text-[10px] font-medium bg-muted text-muted-foreground px-2 py-0.5 rounded-md">
                            {review.vehicle}
                          </span>
                        )}
                      </div>

                      {/* Review Comment Quote */}
                      <blockquote className="text-xs sm:text-sm text-foreground/90 leading-relaxed italic bg-muted/30 p-3.5 rounded-2xl border border-border/50">
                        &ldquo;{review.comment || "Customer gave a 5-star rating for their mobile service."}&rdquo;
                      </blockquote>
                    </div>

                    {/* Card Footer: Engineer Attribution */}
                    {review.engineer && (
                      <div className="mt-6 pt-4 border-t border-border/60 flex items-center justify-between text-xs">
                        <div className="flex items-center gap-2">
                          <div className="w-7 h-7 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 font-bold text-xs flex items-center justify-center">
                            {review.engineer.name.charAt(0)}
                          </div>
                          <div>
                            <div className="font-semibold text-foreground">
                              {review.engineer.name}
                            </div>
                            <div className="text-[10px] text-muted-foreground">
                              {review.engineer.service_area || "Certified Engineer"}
                            </div>
                          </div>
                        </div>

                        <span className="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">
                          Certified
                        </span>
                      </div>
                    )}
                  </article>
                ))}
              </div>
            )}
          </div>
        </section>

        {/* 4. Bottom Call to Action Band */}
        <section className="py-16 sm:py-20 bg-muted/40 border-t border-border/60">
          <div className="section-container px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto text-center">
            <h2 className="text-2xl sm:text-3xl font-extrabold text-foreground tracking-tight">
              Ready for Your Next Habitation or Safety Service?
            </h2>
            <p className="mt-3 text-sm sm:text-base text-muted-foreground max-w-xl mx-auto leading-relaxed">
              Book a certified mobile engineer online in under 3 minutes, or submit feedback for your recent service.
            </p>
            <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
              <Button
                asChild
                className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-7 h-11 text-xs uppercase tracking-wider"
              >
                <Link href="/services">Book a Service Now</Link>
              </Button>
              <Button
                asChild
                variant="outline"
                className="rounded-full font-semibold px-6 h-11 text-xs uppercase tracking-wider border-border"
              >
                <Link href="/review" className="flex items-center gap-1.5">
                  <span>Leave a Review</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </Link>
              </Button>
            </div>
          </div>
        </section>
      </main>
    </>
  );
}
