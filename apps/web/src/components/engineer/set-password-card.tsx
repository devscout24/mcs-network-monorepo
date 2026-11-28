"use client";

import { useState, useEffect, type FormEvent } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { Loader2, AlertCircle } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import type { SetPasswordFormConfig } from "@/interface/engineer";
import { SET_PASSWORD_FORM } from "@/constants/engineer";
import { engineerAuthService } from "@/lib/api/services/engineer-auth.service";
import { ApiError } from "@/lib/api/errors";

/**
 * Props for the {@link SetPasswordCard} component.
 */
export interface SetPasswordCardProps {
  /** Dynamic CMS configuration for password setup card. Defaults to {@link SET_PASSWORD_FORM}. */
  content?: SetPasswordFormConfig;
  /** Pre-filled email address for account setup. Defaults to verified token email or email parameter. */
  email?: string;
  /** Optional custom redirect URL after password setup. */
  redirectHref?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that manages the first-time password setup form for new engineers.
 * Validates matching passwords and connects to the backend API to issue a Sanctum token cookie.
 * Implements Figma node 762:12 right column setup card.
 */
export function SetPasswordCard({
  content = SET_PASSWORD_FORM,
  email,
  redirectHref = "/dashboard",
  className,
}: SetPasswordCardProps) {
  const router = useRouter();
  const searchParams = useSearchParams();

  const tokenFromUrl = searchParams.get("token") || "";
  const emailFromUrl = searchParams.get("email") || "";

  const [candidateEmail, setCandidateEmail] = useState<string>(email || emailFromUrl || "");
  const [isLoadingToken, setIsLoadingToken] = useState<boolean>(false);
  const [newPassword, setNewPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    if (emailFromUrl) {
      setCandidateEmail(emailFromUrl);
      return;
    }

    if (tokenFromUrl && !candidateEmail) {
      setIsLoadingToken(true);
      engineerAuthService
        .verifyOnboardingToken(tokenFromUrl)
        .then((res) => {
          if (res?.email) {
            setCandidateEmail(res.email);
          }
        })
        .catch(() => {
          // Token verification error will be handled upon form submit or banner
        })
        .finally(() => {
          setIsLoadingToken(false);
        });
    }
  }, [tokenFromUrl, emailFromUrl]);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);

    if (!tokenFromUrl) {
      setError("Missing invitation token. Please open the link directly from your welcome email.");
      return;
    }

    if (newPassword.length < 8) {
      setError("Password must be at least 8 characters long.");
      return;
    }

    if (newPassword !== confirmPassword) {
      setError("Passwords do not match.");
      return;
    }

    setIsSubmitting(true);
    try {
      await engineerAuthService.setPassword({
        token: tokenFromUrl,
        password: newPassword,
        password_confirmation: confirmPassword,
      });

      toast.success("Password created successfully! Welcome to MCS Network.");
      router.push(redirectHref);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
      } else {
        setError("Failed to set password. Please check your invitation link and try again.");
      }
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

      {!tokenFromUrl && (
        <div className="mt-4 rounded-xl bg-amber-500/10 border border-amber-500/20 p-3.5 flex items-start gap-2.5 text-xs text-amber-900 font-medium">
          <AlertCircle className="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
          <span>
            No invitation token detected. Please make sure you are clicking the &quot;Set Your Password&quot; button directly from your MCS Network welcome email.
          </span>
        </div>
      )}

      <form onSubmit={handleSubmit} className="mt-6 flex flex-col gap-4">
        {error && (
          <div className="rounded-lg bg-destructive/10 border border-destructive/20 p-3 text-xs text-destructive font-medium">
            {error}
          </div>
        )}

        <div className="flex flex-col gap-1.5">
          <div className="flex items-center justify-between">
            <Label
              htmlFor="setup-email"
              className="text-xs font-medium text-foreground/80"
            >
              Account Email
            </Label>
            {candidateEmail && (
              <span className="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                Verified Account
              </span>
            )}
          </div>
          <Input
            id="setup-email"
            type="email"
            placeholder={isLoadingToken ? "Locating your account..." : "e.g. name@example.com"}
            value={candidateEmail}
            onChange={(e) => setCandidateEmail(e.target.value)}
            disabled={Boolean(candidateEmail)}
            className={cn(
              "h-11 rounded-lg border-input text-sm",
              candidateEmail
                ? "bg-muted/50 text-muted-foreground cursor-not-allowed"
                : "bg-background/50 focus-visible:ring-primary"
            )}
          />
        </div>

        <div className="flex flex-col gap-1.5">
          <Label
            htmlFor="setup-new-password"
            className="text-xs font-medium text-foreground/80"
          >
            New Password
          </Label>
          <Input
            id="setup-new-password"
            type="password"
            placeholder={content.passwordPlaceholder}
            required
            value={newPassword}
            onChange={(e) => setNewPassword(e.target.value)}
            className="h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
          />
        </div>

        <div className="flex flex-col gap-1.5">
          <Label
            htmlFor="setup-confirm-password"
            className="text-xs font-medium text-foreground/80"
          >
            Confirm New Password
          </Label>
          <Input
            id="setup-confirm-password"
            type="password"
            placeholder={content.confirmPasswordPlaceholder}
            required
            value={confirmPassword}
            onChange={(e) => setConfirmPassword(e.target.value)}
            className="h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
          />
        </div>

        <div className="pt-2">
          <Button
            type="submit"
            disabled={isSubmitting || !tokenFromUrl}
            className="w-full rounded-full bg-primary hover:bg-primary/90 text-white font-semibold py-3 h-11 text-xs uppercase tracking-wider shadow-sm transition-all"
          >
            {isSubmitting ? (
              <>
                <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                Setting password...
              </>
            ) : (
              content.submitButtonText
            )}
          </Button>
        </div>

        <p className="mt-4 text-center text-xs text-muted-foreground leading-relaxed">
          By continuing you agree to MCS Network&apos;s{" "}
          <span className="text-primary hover:underline cursor-pointer">Terms &amp; Services</span> and{" "}
          <span className="text-primary hover:underline cursor-pointer">Privacy Policy</span>.
        </p>
      </form>
    </div>
  );
}
