"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import { Star, Loader2, Sparkles, ChevronDown, ChevronUp } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Textarea } from "@/components/ui/textarea";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { REVIEW_FORM_CONFIG } from "@/constants/review";
import { reviewsService } from "@/lib/api/services/reviews.service";

/**
 * Props for the {@link ReviewFormCard} component.
 */
export interface ReviewFormCardProps {
  /** Job service heading. Defaults to {@link REVIEW_FORM_CONFIG.jobTitle}. */
  jobTitle?: string;
  /** Job completion details. Defaults to {@link REVIEW_FORM_CONFIG.jobDetails}. */
  jobDetails?: string;
  /** Single-use review verification token. */
  token?: string;
  /** Assigned engineer name. */
  engineerName?: string;
  /** Custom redirect URL after submitting. */
  successRedirectHref?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that provides an interactive customer feedback form with a 5-star rating selector,
 * detailed sub-category ratings, and live API submission.
 */
export function ReviewFormCard({
  jobTitle = REVIEW_FORM_CONFIG.jobTitle,
  jobDetails = REVIEW_FORM_CONFIG.jobDetails,
  token,
  engineerName,
  successRedirectHref = "/review/confirmation",
  className,
}: ReviewFormCardProps) {
  const router = useRouter();
  const [rating, setRating] = useState<number>(5);
  const [hoverRating, setHoverRating] = useState<number>(0);
  const [feedback, setFeedback] = useState("");
  const [punctualityRating, setPunctualityRating] = useState<number>(5);
  const [qualityRating, setQualityRating] = useState<number>(5);
  const [commRating, setCommRating] = useState<number>(5);
  const [showSubRatings, setShowSubRatings] = useState(false);
  const [tokenInput, setTokenInput] = useState(token || "");
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);

    const tokenToUse = (token || tokenInput || "sample-review-token").trim();

    try {
      const res = await reviewsService.submitReview({
        token: tokenToUse,
        overall_rating: rating,
        punctuality_rating: punctualityRating,
        quality_rating: qualityRating,
        communication_rating: commRating,
        comment: feedback,
      });

      if (res.success) {
        toast.success("Review submitted! Thank you for your feedback.");
        router.push(successRedirectHref);
      } else {
        toast.error(res.message || "Failed to submit review. Please try again.");
      }
    } catch (err: unknown) {
      const message =
        err instanceof Error
          ? err.message
          : "An unexpected error occurred. Please try again.";
      toast.error(message);
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div
      className={cn(
        "rounded-3xl bg-card border border-border p-8 sm:p-10 shadow-sm",
        className
      )}
    >
      {/* Completed Service Summary Box */}
      <div className="rounded-2xl bg-emerald-50/80 border border-emerald-100 dark:bg-emerald-950/20 dark:border-emerald-900/30 p-5 mb-6">
        <div className="flex items-center gap-2 text-emerald-800 dark:text-emerald-400 font-semibold text-xs uppercase tracking-wider mb-1">
          <Sparkles className="w-3.5 h-3.5" />
          <span>Verified Service Completion</span>
        </div>
        <h3 className="text-base font-bold text-emerald-950 dark:text-emerald-200">
          {jobTitle}
        </h3>
        <p className="mt-1 text-xs text-emerald-700/90 dark:text-emerald-400">
          {jobDetails}
        </p>
      </div>

      <form onSubmit={handleSubmit} className="flex flex-col gap-6">
        {/* Token Input if not provided via URL parameter */}
        {!token && (
          <div className="flex flex-col gap-1.5 p-3.5 rounded-2xl bg-muted/40 border border-border">
            <Label htmlFor="review-token" className="text-xs font-semibold text-foreground">
              Review Token or Reference
            </Label>
            <Input
              id="review-token"
              placeholder="e.g. sample-review-token or your email link token"
              value={tokenInput}
              onChange={(e) => setTokenInput(e.target.value)}
              className="text-xs font-mono h-9 bg-background"
            />
            <p className="text-[11px] text-muted-foreground">
              Found on your job completion email or flyer. Default test token: <code className="text-primary font-bold">sample-review-token</code>.
            </p>
          </div>
        )}

        {/* Primary Overall Star Rating Section */}
        <div className="flex flex-col gap-2">
          <div className="flex items-center justify-between">
            <Label className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
              {REVIEW_FORM_CONFIG.ratingLabel}
            </Label>
            <span className="text-xs font-bold text-amber-500">
              {hoverRating > 0 ? hoverRating : rating} of 5 Stars
            </span>
          </div>

          <div className="flex items-center gap-2 py-1">
            {[1, 2, 3, 4, 5].map((starValue) => {
              const isFilled =
                hoverRating > 0
                  ? starValue <= hoverRating
                  : starValue <= rating;

              return (
                <button
                  key={starValue}
                  type="button"
                  onClick={() => setRating(starValue)}
                  onMouseEnter={() => setHoverRating(starValue)}
                  onMouseLeave={() => setHoverRating(0)}
                  aria-label={`Rate ${starValue} stars`}
                  className="p-1.5 text-amber-400 transition-transform hover:scale-115 focus:outline-hidden focus:ring-2 focus:ring-primary rounded-lg"
                >
                  <Star
                    className={cn(
                      "h-8 w-8 transition-colors",
                      isFilled
                        ? "fill-amber-400 text-amber-400 drop-shadow-xs"
                        : "fill-transparent text-muted-foreground/30"
                    )}
                  />
                </button>
              );
            })}
          </div>
        </div>

        {/* Detailed Breakdown Toggle */}
        <div className="border-t border-b border-border/60 py-3">
          <button
            type="button"
            onClick={() => setShowSubRatings(!showSubRatings)}
            className="flex items-center justify-between w-full text-xs font-semibold text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
          >
            <span>Detailed ratings (Punctuality, Quality, Communication)</span>
            {showSubRatings ? (
              <ChevronUp className="w-4 h-4 ml-2" />
            ) : (
              <ChevronDown className="w-4 h-4 ml-2" />
            )}
          </button>

          {showSubRatings && (
            <div className="mt-4 space-y-3.5 pt-1">
              {/* Punctuality */}
              <div className="flex items-center justify-between">
                <span className="text-xs text-foreground font-medium">Punctuality & Arrival</span>
                <div className="flex items-center gap-1">
                  {[1, 2, 3, 4, 5].map((s) => (
                    <button
                      key={s}
                      type="button"
                      onClick={() => setPunctualityRating(s)}
                      className="p-0.5"
                    >
                      <Star
                        className={cn(
                          "w-4 h-4",
                          s <= punctualityRating ? "fill-amber-400 text-amber-400" : "text-muted-foreground/30"
                        )}
                      />
                    </button>
                  ))}
                  <span className="text-[11px] font-bold ml-1 text-muted-foreground">{punctualityRating}/5</span>
                </div>
              </div>

              {/* Work Quality */}
              <div className="flex items-center justify-between">
                <span className="text-xs text-foreground font-medium">Inspection Quality & Care</span>
                <div className="flex items-center gap-1">
                  {[1, 2, 3, 4, 5].map((s) => (
                    <button
                      key={s}
                      type="button"
                      onClick={() => setQualityRating(s)}
                      className="p-0.5"
                    >
                      <Star
                        className={cn(
                          "w-4 h-4",
                          s <= qualityRating ? "fill-amber-400 text-amber-400" : "text-muted-foreground/30"
                        )}
                      />
                    </button>
                  ))}
                  <span className="text-[11px] font-bold ml-1 text-muted-foreground">{qualityRating}/5</span>
                </div>
              </div>

              {/* Communication */}
              <div className="flex items-center justify-between">
                <span className="text-xs text-foreground font-medium">Engineer Communication</span>
                <div className="flex items-center gap-1">
                  {[1, 2, 3, 4, 5].map((s) => (
                    <button
                      key={s}
                      type="button"
                      onClick={() => setCommRating(s)}
                      className="p-0.5"
                    >
                      <Star
                        className={cn(
                          "w-4 h-4",
                          s <= commRating ? "fill-amber-400 text-amber-400" : "text-muted-foreground/30"
                        )}
                      />
                    </button>
                  ))}
                  <span className="text-[11px] font-bold ml-1 text-muted-foreground">{commRating}/5</span>
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Textarea Feedback */}
        <div className="flex flex-col gap-2">
          <Label
            htmlFor="feedback-text"
            className="text-xs font-semibold uppercase tracking-wider text-muted-foreground"
          >
            {REVIEW_FORM_CONFIG.feedbackLabel}
          </Label>
          <Textarea
            id="feedback-text"
            placeholder={REVIEW_FORM_CONFIG.feedbackPlaceholder}
            rows={4}
            value={feedback}
            onChange={(e) => setFeedback(e.target.value)}
            className="rounded-2xl border-input bg-background/50 focus-visible:ring-primary text-sm p-3.5"
          />
        </div>

        {/* Submit Button */}
        <div>
          <Button
            type="submit"
            disabled={isSubmitting}
            className="w-full rounded-full bg-primary hover:bg-primary/90 text-white font-semibold py-3 h-11 text-xs uppercase tracking-wider shadow-sm transition-all cursor-pointer"
          >
            {isSubmitting ? (
              <>
                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                Submitting review...
              </>
            ) : (
              REVIEW_FORM_CONFIG.submitButtonText
            )}
          </Button>
          {engineerName && (
            <p className="mt-2.5 text-center text-[11px] text-muted-foreground">
              Your feedback will be delivered directly to {engineerName} and helps maintain high network standards.
            </p>
          )}
        </div>
      </form>
    </div>
  );
}

