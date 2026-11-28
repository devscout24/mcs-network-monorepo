"use client";

import { useState, type FormEvent } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Eye, EyeOff, Loader2 } from "lucide-react";
import { toast } from "sonner";
import { cn } from "@/lib/utils";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Button } from "@/components/ui/button";
import type { EngineerLoginFormConfig } from "@/interface/engineer";
import { ENGINEER_LOGIN_FORM } from "@/constants/engineer";
import { engineerAuthService } from "@/lib/api/services/engineer-auth.service";
import { ApiError } from "@/lib/api/errors";

/**
 * Props for the {@link LoginCard} component.
 */
export interface LoginCardProps {
  /** Dynamic CMS configuration for login card. Defaults to {@link ENGINEER_LOGIN_FORM}. */
  content?: EngineerLoginFormConfig;
  /** Optional custom redirect URL after successful login. */
  redirectHref?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that manages the interactive engineer portal login form.
 * Handles authentication inputs, API validation, cookie token storage, and recovery link.
 * Implements Figma node 589:67 right column login card.
 */
export function LoginCard({
  content = ENGINEER_LOGIN_FORM,
  redirectHref = "/dashboard",
  className,
}: LoginCardProps) {
  const router = useRouter();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);
    setIsSubmitting(true);

    try {
      await engineerAuthService.login({
        email: email.trim(),
        password,
      });

      toast.success("Welcome back! Redirecting to dashboard...");
      router.push(redirectHref);
    } catch (err) {
      if (err instanceof ApiError) {
        setError(err.message);
      } else {
        setError("Failed to sign in. Please verify your credentials and network connection.");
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

      <form onSubmit={handleSubmit} className="mt-6 flex flex-col gap-4">
        {error && (
          <div className="rounded-lg bg-destructive/10 border border-destructive/20 p-3 text-xs text-destructive font-medium">
            {error}
          </div>
        )}

        <div className="flex flex-col gap-1.5">
          <Label
            htmlFor="login-email"
            className="text-xs font-medium text-foreground/80"
          >
            Email address
          </Label>
          <Input
            id="login-email"
            type="email"
            placeholder={content.emailPlaceholder}
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            className="h-11 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
          />
        </div>

        <div className="flex flex-col gap-1.5">
          <Label
            htmlFor="login-password"
            className="text-xs font-medium text-foreground/80"
          >
            Password
          </Label>
          <div className="relative">
            <Input
              id="login-password"
              type={showPassword ? "text" : "password"}
              placeholder={content.passwordPlaceholder}
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="h-11 pr-10 rounded-lg border-input bg-background/50 focus-visible:ring-primary text-sm"
            />
            <button
              type="button"
              onClick={() => setShowPassword((prev) => !prev)}
              aria-label={showPassword ? "Hide password" : "Show password"}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
            >
              {showPassword ? (
                <EyeOff className="h-4 w-4" />
              ) : (
                <Eye className="h-4 w-4" />
              )}
            </button>
          </div>
        </div>

        <div className="flex justify-end">
          <Link
            href={content.forgotPasswordHref}
            className="text-xs font-medium text-primary hover:underline transition-colors"
          >
            {content.forgotPasswordLabel}
          </Link>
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
                Logging in...
              </>
            ) : (
              content.submitButtonText
            )}
          </Button>
        </div>

        <p className="mt-4 text-center text-xs text-muted-foreground leading-relaxed">
          Don&apos;t have login details?{" "}
          <Link href="/contact" className="text-primary hover:underline font-medium">
            Contact MCS Network
          </Link>{" "}
          to get set up as an engineer.
        </p>
      </form>
    </div>
  );
}
