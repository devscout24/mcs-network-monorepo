"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import { Loader2 } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import type { EngineerApplicationFormConfig } from "@/interface/engineer";
import { ENGINEER_APPLICATION_FORM } from "@/constants/engineer";
import { engineerService } from "@/lib/api/services/engineer.service";

/**
 * Props for the {@link ApplicationFormCard} component.
 */
export interface ApplicationFormCardProps {
  /** Dynamic CMS configuration for the application form. Defaults to {@link ENGINEER_APPLICATION_FORM}. */
  content?: EngineerApplicationFormConfig;
  /** Optional custom redirect URL after successful submission. */
  successRedirectHref?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that manages the interactive engineer application form.
 * Captures applicant details and submits to POST /api/engineers/apply.
 * Implements Figma node 517:7050 right column form card.
 */
export function ApplicationFormCard({
  content = ENGINEER_APPLICATION_FORM,
  successRedirectHref = "/engineer-application/confirmation",
  className,
}: ApplicationFormCardProps) {
  const router = useRouter();
  const [formData, setFormData] = useState<Record<string, string>>({
    fullName: "",
    email: "",
    phone: "",
    location: "",
  });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  const fieldsToRender =
    content.fields && content.fields.length > 0
      ? content.fields
      : ENGINEER_APPLICATION_FORM.fields;

  const handleChange = (name: string, value: string) => {
    let sanitizedValue = value;
    if (name === "location") {
      sanitizedValue = value.toUpperCase().slice(0, 10);
    }
    setFormData((prev) => ({ ...prev, [name]: sanitizedValue }));
    if (fieldErrors[name]) {
      setFieldErrors((prev) => {
        const next = { ...prev };
        delete next[name];
        return next;
      });
    }
  };

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setFieldErrors({});

    if (!formData.fullName || !formData.email || !formData.phone || !formData.location) {
      toast.error("Please fill in all required fields.");
      return;
    }

    const ukPostcodeRegex = /^[A-Z]{1,2}[0-9][0-9A-Z]?\s?[0-9][A-Z]{2}$/i;
    if (!ukPostcodeRegex.test(formData.location.trim())) {
      const postcodeMsg = "Please enter a valid UK postcode (e.g. LS1 2AB, YO1 7AA).";
      setFieldErrors((prev) => ({ ...prev, location: postcodeMsg }));
      toast.error(postcodeMsg);
      return;
    }

    setIsSubmitting(true);
    try {
      const res = await engineerService.submitApplication({
        fullName: formData.fullName.trim(),
        email: formData.email.trim(),
        phone: formData.phone.trim(),
        location: formData.location.trim().toUpperCase(),
      });

      if (res.success) {
        toast.success(res.message || "Application submitted successfully!");
        router.push(successRedirectHref);
      } else {
        const newErrors: Record<string, string> = {};
        if (res.errors) {
          if (res.errors.email?.[0]) newErrors.email = res.errors.email[0];
          if (res.errors.phone?.[0]) newErrors.phone = res.errors.phone[0];
          if (res.errors.name?.[0] || res.errors.fullName?.[0]) {
            newErrors.fullName = res.errors.name?.[0] || res.errors.fullName?.[0];
          }
          if (res.errors.postcode?.[0] || res.errors.location?.[0]) {
            newErrors.location = res.errors.postcode?.[0] || res.errors.location?.[0];
          }
          setFieldErrors(newErrors);
        }

        const primaryError =
          res.errors?.email?.[0] ||
          res.errors?.postcode?.[0] ||
          res.errors?.location?.[0] ||
          res.errors?.phone?.[0] ||
          res.errors?.name?.[0] ||
          res.message ||
          "Failed to submit application. Please check your details.";

        toast.error(primaryError);
      }
    } catch {
      toast.error("An unexpected error occurred. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div
      className={cn(
        "rounded-2xl sm:rounded-3xl bg-card border border-border/80 p-6 sm:p-8 lg:p-10 shadow-xs",
        className
      )}
    >
      <span className="text-xs font-bold tracking-widest uppercase text-primary">
        {content.tag}
      </span>
      <h2 className="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-foreground">
        {content.title}
      </h2>
      <p className="mt-2 text-xs sm:text-sm text-muted-foreground leading-relaxed">
        {content.description}
      </p>

      <form onSubmit={handleSubmit} className="mt-6 flex flex-col gap-4">
        {fieldsToRender.map((field) => (
          <div key={field.name} className="flex flex-col gap-1.5">
            <Label
              htmlFor={field.name}
              className="text-xs font-medium text-foreground/80"
            >
              {field.label}
              {field.required && <span className="text-destructive ml-0.5">*</span>}
            </Label>
            <Input
              id={field.name}
              name={field.name}
              type={field.type}
              placeholder={field.placeholder}
              required={field.required}
              maxLength={field.maxLength ?? (field.name === "location" ? 10 : undefined)}
              value={formData[field.name] || ""}
              onChange={(e) => handleChange(field.name, e.target.value)}
              className={cn(
                "h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm",
                field.name === "location" && "uppercase font-mono tracking-wider",
                fieldErrors[field.name] && "border-destructive focus-visible:ring-destructive"
              )}
            />
            {fieldErrors[field.name] && (
              <span className="text-xs text-destructive font-medium">
                {fieldErrors[field.name]}
              </span>
            )}
            {field.name === "location" && !fieldErrors.location && (
              <span className="text-[11px] text-muted-foreground">
                UK format, max 10 characters (e.g. LS1 2AB)
              </span>
            )}
          </div>
        ))}

        <div className="pt-2">
          <Button
            type="submit"
            disabled={isSubmitting}
            className="w-full sm:w-auto rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-8 py-3 h-11 text-xs uppercase tracking-wider shadow-sm transition-all"
          >
            {isSubmitting ? (
              <>
                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                Submitting...
              </>
            ) : (
              content.submitButtonText
            )}
          </Button>
        </div>
      </form>
    </div>
  );
}
