"use client";

import { useState, type FormEvent } from "react";
import Link from "next/link";
import { Loader2, MailCheck, ArrowLeft } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import { engineerAuthService } from "@/lib/api/services/engineer-auth.service";
import { ApiError } from "@/lib/api/errors";

export interface ForgotPasswordCardProps {
  className?: string;
}

/**
 * Client component that manages the engineer password reset request form.
 * Prompts for the registered account email and triggers the backend reset mailable.
 */
export function ForgotPasswordCard({ className }: ForgotPasswordCardProps) {
  const [email, setEmail] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isSuccess, setIsSuccess] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);

    const cleanEmail = email.trim();
    if (!cleanEmail) {
      setError("Please enter your registered email address.");
      return;
    }

    setIsSubmitting(true);
    try {
      await engineerAuthService.forgotPassword(cleanEmail);
      setIsSuccess(true);
      toast.success("Password reset instructions dispatched!");
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
      } else {
        setError("Failed to dispatch reset link. Please check your connection and try again.");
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
        Engineer Account Recovery
      </span>
      <h2 className="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-foreground">
        Forgot Your Password?
      </h2>
      <p className="mt-2 text-xs sm:text-sm text-muted-foreground leading-relaxed">
        Enter your registered email address and we&apos;ll send you secure instructions to reset your password.
      </p>

      {isSuccess ? (
        <div className="mt-6 flex flex-col gap-4">
          <div className="rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-5 text-center flex flex-col items-center gap-3">
            <div className="w-12 h-12 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
              <MailCheck className="w-6 h-6" />
            </div>
            <div>
              <h3 className="text-sm font-bold text-foreground">Reset Email Sent</h3>
              <p className="mt-1.5 text-xs text-muted-foreground leading-relaxed">
                If an account exists for <strong className="text-foreground">{email}</strong>, we have dispatched a password reset link. Please check your inbox and spam folder.
              </p>
            </div>
          </div>

          <div className="pt-2 flex flex-col gap-3">
            <Button
              type="button"
              variant="outline"
              onClick={() => {
                setIsSuccess(false);
                setEmail("");
              }}
              className="w-full rounded-full text-xs uppercase tracking-wider h-11"
            >
              Send to a different email
            </Button>

            <Link
              href="/engineer-login"
              className="inline-flex items-center justify-center gap-2 text-xs font-semibold text-primary hover:underline transition-colors py-2"
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Back to Sign In</span>
            </Link>
          </div>
        </div>
      ) : (
        <form onSubmit={handleSubmit} className="mt-6 flex flex-col gap-4">
          {error && (
            <div className="rounded-lg bg-destructive/10 border border-destructive/20 p-3 text-xs text-destructive font-medium">
              {error}
            </div>
          )}

          <div className="flex flex-col gap-1.5">
            <Label
              htmlFor="forgot-email"
              className="text-xs font-medium text-foreground/80"
            >
              Registered Email Address
            </Label>
            <Input
              id="forgot-email"
              type="email"
              placeholder="e.g. dave.miller@mcsnetwork.co.uk"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
            />
          </div>

          <div className="pt-2">
            <Button
              type="submit"
              disabled={isSubmitting}
              className="w-full rounded-full bg-primary hover:bg-primary/90 text-white font-semibold py-3 h-11 text-xs uppercase tracking-wider shadow-sm transition-all"
            >
              {isSubmitting ? (
                <>
                  <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                  Sending link...
                </>
              ) : (
                "Send Reset Link"
              )}
            </Button>
          </div>

          <div className="pt-2 flex justify-center">
            <Link
              href="/engineer-login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors"
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Return to Sign In</span>
            </Link>
          </div>
        </form>
      )}
    </div>
  );
}

