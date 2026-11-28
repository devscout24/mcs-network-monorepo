"use client";

import { useState, type FormEvent } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { Loader2, AlertCircle, CheckCircle2 } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { engineerAuthService } from "@/lib/api/services/engineer-auth.service";
import { ApiError } from "@/lib/api/errors";

export interface ResetPasswordCardProps {
  className?: string;
}

/**
 * Client component that manages the engineer password reset submission.
 * Validates the reset token and email from query params and submits the new password.
 */
export function ResetPasswordCard({ className }: ResetPasswordCardProps) {
  const router = useRouter();
  const searchParams = useSearchParams();

  const tokenFromUrl = searchParams.get("token") || "";
  const emailFromUrl = searchParams.get("email") || "";

  const [newPassword, setNewPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isSuccess, setIsSuccess] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);

    if (!tokenFromUrl || !emailFromUrl) {
      setError("Missing reset token or email. Please use the link sent to your email.");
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
      await engineerAuthService.resetPassword({
        token: tokenFromUrl,
        email: emailFromUrl,
        password: newPassword,
        password_confirmation: confirmPassword,
      });

      setIsSuccess(true);
      toast.success("Password reset successfully! You can now log in.");
      setTimeout(() => {
        router.push("/engineer-login");
      }, 2500);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
      } else {
        setError("Failed to reset password. The link may have expired. Please request a new one.");
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const hasValidParams = Boolean(tokenFromUrl && emailFromUrl);

  return (
    <div
      className={cn(
        "rounded-2xl sm:rounded-3xl bg-card border border-border/80 p-6 sm:p-8 lg:p-10 shadow-xs",
        className
      )}
    >
      <span className="text-xs font-bold tracking-widest uppercase text-primary">
        Security &amp; Credentials
      </span>
      <h2 className="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-foreground">
        Choose a New Password
      </h2>
      <p className="mt-2 text-xs sm:text-sm text-muted-foreground leading-relaxed">
        Enter your new secure password below to regain access to your engineer portal.
      </p>

      {!hasValidParams && (
        <div className="mt-5 rounded-xl bg-amber-500/10 border border-amber-500/20 p-4 flex items-start gap-3 text-xs text-amber-900 dark:text-amber-200 font-medium">
          <AlertCircle className="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
          <div className="space-y-2">
            <span>
              Missing or incomplete reset link parameters. Please ensure you clicked the exact link in your password reset email.
            </span>
            <div>
              <Link
                href="/forgot-password"
                className="text-primary hover:underline font-semibold block"
              >
                Request a new password reset link &rarr;
              </Link>
            </div>
          </div>
        </div>
      )}

      {isSuccess ? (
        <div className="mt-6 rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-6 text-center flex flex-col items-center gap-3">
          <div className="w-12 h-12 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
            <CheckCircle2 className="w-6 h-6" />
          </div>
          <div>
            <h3 className="text-base font-bold text-foreground">Password Reset Complete!</h3>
            <p className="mt-1.5 text-xs text-muted-foreground leading-relaxed">
              Your password has been updated. Redirecting you to sign in...
            </p>
          </div>
          <Link
            href="/engineer-login"
            className="mt-2 inline-flex items-center justify-center rounded-full bg-primary hover:bg-primary/90 text-white font-semibold px-6 py-2.5 text-xs uppercase tracking-wider transition-all"
          >
            Go to Sign In
          </Link>
        </div>
      ) : (
        <form onSubmit={handleSubmit} className="mt-6 flex flex-col gap-4">
          {error && (
            <div className="rounded-lg bg-destructive/10 border border-destructive/20 p-3 text-xs text-destructive font-medium">
              {error}
            </div>
          )}

          {emailFromUrl && (
            <div className="flex flex-col gap-1.5">
              <Label className="text-xs font-medium text-foreground/80">
                Account Email
              </Label>
              <Input
                type="email"
                value={emailFromUrl}
                disabled
                className="h-11 rounded-lg border-input bg-muted/50 text-muted-foreground text-sm cursor-not-allowed"
              />
            </div>
          )}

          <div className="flex flex-col gap-1.5">
            <Label
              htmlFor="reset-new-password"
              className="text-xs font-medium text-foreground/80"
            >
              New Password
            </Label>
            <Input
              id="reset-new-password"
              type="password"
              placeholder="Minimum 8 characters"
              required
              disabled={!hasValidParams || isSubmitting}
              value={newPassword}
              onChange={(e) => setNewPassword(e.target.value)}
              className="h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
            />
          </div>

          <div className="flex flex-col gap-1.5">
            <Label
              htmlFor="reset-confirm-password"
              className="text-xs font-medium text-foreground/80"
            >
              Confirm New Password
            </Label>
            <Input
              id="reset-confirm-password"
              type="password"
              placeholder="Confirm new password"
              required
              disabled={!hasValidParams || isSubmitting}
              value={confirmPassword}
              onChange={(e) => setConfirmPassword(e.target.value)}
              className="h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
            />
          </div>

          <div className="pt-2">
            <Button
              type="submit"
              disabled={!hasValidParams || isSubmitting}
              className="w-full rounded-full bg-primary hover:bg-primary/90 text-white font-semibold py-3 h-11 text-xs uppercase tracking-wider shadow-sm transition-all"
            >
              {isSubmitting ? (
                <>
                  <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                  Updating Password...
                </>
              ) : (
                "Update Password"
              )}
            </Button>
          </div>

          <p className="mt-4 text-center text-xs text-muted-foreground leading-relaxed">
            Remembered your credentials?{" "}
            <Link href="/engineer-login" className="text-primary hover:underline font-semibold">
              Sign In
            </Link>
          </p>
        </form>
      )}
    </div>
  );
}

