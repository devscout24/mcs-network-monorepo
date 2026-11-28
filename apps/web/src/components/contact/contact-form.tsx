"use client";

import { useState } from "react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { Label } from "@/components/ui/label";
import { contactService } from "@/lib/api/services/contact.service";
import { ApiError } from "@/lib/api/errors";
import { CheckCircle2, AlertCircle, Loader2 } from "lucide-react";
import { toast } from "sonner";
import type { ContactFormConfig } from "@/interface/contact";

/**
 * Props for the {@link ContactForm} component.
 */
export interface ContactFormProps {
  /** Optional form display config (title, submit label, success message). */
  config?: Partial<ContactFormConfig>;
  /** Optional custom class names. */
  className?: string;
  /** Optional callback triggered upon successful submission. */
  onSuccess?: () => void;
}

/**
 * Interactive client component that renders the fixed "Send Us a Message" contact form.
 * Implements Figma node 502:6518 on the Contact page.
 * Uses fixed, production-standard fields and connects directly to POST /api/contact.
 */
export function ContactForm({
  config,
  className,
  onSuccess,
}: ContactFormProps) {
  const formTitle = config?.title || "Send Us a Message";
  const submitButtonText = config?.submitButtonText || "Send Message";
  const successMessage =
    config?.successMessage ||
    "Thank you! Your message has been sent. Our team will be in touch shortly.";

  const [formData, setFormData] = useState({
    fullName: "",
    email: "",
    phone: "",
    message: "",
  });
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [status, setStatus] = useState<"idle" | "submitting" | "success" | "error">("idle");
  const [errorMessage, setErrorMessage] = useState("");

  const handleChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    const { name, value } = e.target;
    setFormData((prev) => ({ ...prev, [name]: value }));
    if (fieldErrors[name]) {
      setFieldErrors((prev) => {
        const next = { ...prev };
        delete next[name];
        return next;
      });
    }
  };

  const handleSubmit = async (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setStatus("submitting");
    setErrorMessage("");
    setFieldErrors({});

    // Client-side quick check
    if (!formData.fullName.trim() || !formData.email.trim() || !formData.message.trim()) {
      setStatus("error");
      setErrorMessage("Please fill in all required fields.");
      return;
    }

    try {
      const res = await contactService.submitInquiry({
        name: formData.fullName.trim(),
        email: formData.email.trim(),
        phone: formData.phone.trim() || undefined,
        message: formData.message.trim(),
      });

      setStatus("success");
      toast.success(res.message || "Your message has been sent successfully!");
      onSuccess?.();
    } catch (err: unknown) {
      setStatus("error");
      if (err instanceof ApiError && err.errors) {
        const firstErr = Object.values(err.errors)[0]?.[0];
        setErrorMessage(firstErr || err.message);

        // Map field-level errors
        const mappedErrors: Record<string, string> = {};
        for (const [key, msgs] of Object.entries(err.errors)) {
          if (msgs && msgs.length > 0) {
            const formKey = key === "name" ? "fullName" : key;
            mappedErrors[formKey] = msgs[0];
          }
        }
        setFieldErrors(mappedErrors);
      } else {
        setErrorMessage(
          err instanceof Error ? err.message : "Something went wrong. Please try again."
        );
      }
      toast.error("Failed to send message. Please review the errors.");
    }
  };

  return (
    <div
      className={cn(
        "rounded-3xl border border-border/80 bg-card p-6 sm:p-10 lg:p-12 shadow-xs transition-shadow duration-200",
        className
      )}
    >
      <h2 className="text-xl sm:text-2xl font-bold text-foreground leading-snug tracking-tight">
        {formTitle}
      </h2>

      {status === "success" ? (
        <div className="mt-8 flex flex-col items-center justify-center py-12 text-center">
          <div className="flex h-16 w-16 items-center justify-center rounded-full bg-primary/10 text-primary mb-4">
            <CheckCircle2 className="h-8 w-8" />
          </div>
          <h3 className="text-xl font-bold text-foreground">Message Sent!</h3>
          <p className="mt-2 text-sm text-muted-foreground max-w-sm">
            {successMessage}
          </p>
          <Button
            type="button"
            variant="outline"
            className="mt-6 rounded-full font-semibold"
            onClick={() => {
              setFormData({ fullName: "", email: "", phone: "", message: "" });
              setStatus("idle");
              setErrorMessage("");
              setFieldErrors({});
            }}
          >
            Send Another Message
          </Button>
        </div>
      ) : (
        <form onSubmit={handleSubmit} className="mt-6 sm:mt-8 space-y-5">
          {status === "error" && errorMessage && (
            <div className="flex items-center gap-2 rounded-xl bg-destructive/10 p-4 text-sm text-destructive">
              <AlertCircle className="h-5 w-5 shrink-0" />
              <span>{errorMessage}</span>
            </div>
          )}

          {/* 1. Full Name (Fixed Field) */}
          <div className="space-y-2">
            <Label
              htmlFor="fullName"
              className="text-xs sm:text-sm font-semibold text-foreground/90"
            >
              Full name
              <span className="text-destructive ml-0.5" aria-hidden="true">
                *
              </span>
            </Label>
            <Input
              id="fullName"
              name="fullName"
              type="text"
              required
              placeholder="e.g. Alex Morgan"
              value={formData.fullName}
              onChange={handleChange}
              className={cn(
                "h-12 rounded-xl border-border/80 bg-background/50 text-sm focus:border-primary focus:ring-1 focus:ring-primary placeholder:text-muted-foreground",
                fieldErrors.fullName && "border-destructive focus:border-destructive focus:ring-destructive"
              )}
            />
            {fieldErrors.fullName && (
              <p className="text-xs text-destructive">{fieldErrors.fullName}</p>
            )}
          </div>

          {/* 2. Email Address (Fixed Field) */}
          <div className="space-y-2">
            <Label
              htmlFor="email"
              className="text-xs sm:text-sm font-semibold text-foreground/90"
            >
              Email address
              <span className="text-destructive ml-0.5" aria-hidden="true">
                *
              </span>
            </Label>
            <Input
              id="email"
              name="email"
              type="email"
              required
              placeholder="e.g. sarah@email.com"
              value={formData.email}
              onChange={handleChange}
              className={cn(
                "h-12 rounded-xl border-border/80 bg-background/50 text-sm focus:border-primary focus:ring-1 focus:ring-primary placeholder:text-muted-foreground",
                fieldErrors.email && "border-destructive focus:border-destructive focus:ring-destructive"
              )}
            />
            {fieldErrors.email && (
              <p className="text-xs text-destructive">{fieldErrors.email}</p>
            )}
          </div>

          {/* 3. Phone Number (Fixed Field) */}
          <div className="space-y-2">
            <Label
              htmlFor="phone"
              className="text-xs sm:text-sm font-semibold text-foreground/90"
            >
              Phone number
            </Label>
            <Input
              id="phone"
              name="phone"
              type="tel"
              placeholder="e.g. 07123 456789"
              value={formData.phone}
              onChange={handleChange}
              className={cn(
                "h-12 rounded-xl border-border/80 bg-background/50 text-sm focus:border-primary focus:ring-1 focus:ring-primary placeholder:text-muted-foreground",
                fieldErrors.phone && "border-destructive focus:border-destructive focus:ring-destructive"
              )}
            />
            {fieldErrors.phone && (
              <p className="text-xs text-destructive">{fieldErrors.phone}</p>
            )}
          </div>

          {/* 4. Message (Fixed Field) */}
          <div className="space-y-2">
            <Label
              htmlFor="message"
              className="text-xs sm:text-sm font-semibold text-foreground/90"
            >
              Message
              <span className="text-destructive ml-0.5" aria-hidden="true">
                *
              </span>
            </Label>
            <Textarea
              id="message"
              name="message"
              required
              rows={4}
              placeholder="Tell us how we can help..."
              value={formData.message}
              onChange={handleChange}
              className={cn(
                "rounded-xl border-border/80 bg-background/50 text-sm focus:border-primary focus:ring-1 focus:ring-primary placeholder:text-muted-foreground resize-none",
                fieldErrors.message && "border-destructive focus:border-destructive focus:ring-destructive"
              )}
            />
            {fieldErrors.message && (
              <p className="text-xs text-destructive">{fieldErrors.message}</p>
            )}
          </div>

          <div className="pt-3">
            <Button
              type="submit"
              disabled={status === "submitting"}
              className="rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-8 py-3.5 h-12 text-sm shadow-sm transition-transform active:scale-[0.98]"
            >
              {status === "submitting" ? (
                <>
                  <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                  Sending...
                </>
              ) : (
                submitButtonText
              )}
            </Button>
          </div>
        </form>
      )}
    </div>
  );
}
