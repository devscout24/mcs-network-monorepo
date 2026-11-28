"use client";

import { useState, type FormEvent } from "react";
import { CheckCircle2, Loader2 } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { NEWSLETTER_CONFIG } from "@/constants/news";
import { newsService } from "@/lib/api/services/news.service";

/**
 * Props for the {@link NewsletterBand} component.
 */
export interface NewsletterBandProps {
  /** Section heading. Defaults to {@link NEWSLETTER_CONFIG.title}. */
  title?: string;
  /** Explanatory description. Defaults to {@link NEWSLETTER_CONFIG.description}. */
  description?: string;
  /** Input placeholder. Defaults to {@link NEWSLETTER_CONFIG.placeholder}. */
  placeholder?: string;
  /** Submit button text. Defaults to {@link NEWSLETTER_CONFIG.buttonText}. */
  buttonText?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that provides an interactive email subscription form.
 * Rendered in a dark navy container across the News section.
 */
export function NewsletterBand({
  title = NEWSLETTER_CONFIG.title,
  description = NEWSLETTER_CONFIG.description,
  placeholder = NEWSLETTER_CONFIG.placeholder,
  buttonText = NEWSLETTER_CONFIG.buttonText,
  className,
}: NewsletterBandProps) {
  const [email, setEmail] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isSubscribed, setIsSubscribed] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!email) return;

    setIsSubmitting(true);
    try {
      const res = await newsService.subscribeNewsletter(email);
      if (res.success) {
        setIsSubscribed(true);
        toast.success(res.message || "Thank you for subscribing!");
      } else {
        toast.error(res.message || "Failed to subscribe. Please try again.");
      }
    } catch {
      toast.error("An unexpected error occurred. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <section className={cn("w-full py-10 sm:py-14 md:py-16", className)}>
      <div className="mx-auto w-full max-w-[1214px] px-4 sm:px-6 lg:px-8">
        <div className="rounded-3xl bg-secondary px-6 py-10 sm:py-14 sm:px-12 text-center text-white shadow-md">
        <h2 className="text-xl sm:text-2xl md:text-3xl font-extrabold tracking-tight text-white">
          {title}
        </h2>
        <p className="mt-2.5 text-sm sm:text-base text-white/80 max-w-xl mx-auto leading-relaxed">
          {description}
        </p>

        {isSubscribed ? (
          <div className="mt-6 flex items-center justify-center gap-2 text-emerald-400 font-semibold text-sm sm:text-base">
            <CheckCircle2 className="h-5 w-5" />
            <span>{NEWSLETTER_CONFIG.successMessage}</span>
          </div>
        ) : (
          <form
            onSubmit={handleSubmit}
            className="mt-7 mx-auto flex max-w-lg flex-col sm:flex-row items-center justify-center gap-3"
          >
            <Input
              type="email"
              required
              placeholder={placeholder}
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="h-11 sm:h-12 w-full sm:w-80 rounded-xl border-0 bg-white text-slate-900 placeholder:text-slate-400 focus-visible:ring-primary px-4 text-sm shadow-xs"
            />
            <Button
              type="submit"
              disabled={isSubmitting}
              className="h-11 sm:h-12 w-full sm:w-auto shrink-0 rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-7 text-sm shadow-xs"
            >
              {isSubmitting ? (
                <>
                  <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                  Subscribing...
                </>
              ) : (
                buttonText
              )}
            </Button>
          </form>
        )}
      </div>
      </div>
    </section>
  );
}
