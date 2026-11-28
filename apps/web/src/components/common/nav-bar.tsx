import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import { MobileNav } from "./mobile-nav";
import {
  NAV_LINKS,
  NAV_ACTIONS,
  BRAND_CONFIG,
} from "@/constants/navigation";
import type { NavLink, NavAction } from "@/interface/navigation";

/**
 * Props for the {@link NavBar} component.
 */
export interface NavBarProps {
  /** Optional override for navigation links. Defaults to {@link NAV_LINKS}. */
  links?: readonly NavLink[];
  /** Optional override for action buttons. Defaults to {@link NAV_ACTIONS}. */
  actions?: readonly NavAction[];
  /** Additional custom class names. */
  className?: string;
}

/**
 * Server component that renders the top site navigation bar.
 * Supports desktop horizontal layout and accessible mobile drawer via shadcn Sheet.
 */
export function NavBar({
  links = NAV_LINKS,
  actions = NAV_ACTIONS,
  className,
}: NavBarProps) {
  return (
    <header
      className={cn(
        "sticky top-0 z-50 w-full bg-white/95 backdrop-blur-md border-b border-border/50",
        className
      )}
    >
      <div className="section-container flex h-20 items-center justify-between px-4 sm:px-6 lg:px-8">
        {/* Brand Logo */}
        <Link
          href={BRAND_CONFIG.homeHref}
          className="flex items-center gap-3 focus:outline-hidden focus:ring-2 focus:ring-primary rounded-lg"
          aria-label={BRAND_CONFIG.name}
        >
          <Image
            src="/logo.png"
            alt={BRAND_CONFIG.logoAlt}
            width={500}
            height={500}
            className="h-12 sm:h-22 w-auto object-contain"
            priority
          />
        </Link>

        {/* Desktop Navigation Links */}
        <nav
          aria-label="Main Navigation"
          className="hidden lg:flex items-center gap-6 xl:gap-8"
        >
          {links.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className="text-xs xl:text-sm font-semibold tracking-wider uppercase text-foreground/80 hover:text-primary transition-colors focus:outline-hidden focus:ring-2 focus:ring-primary rounded-sm py-1"
            >
              {item.label}
            </Link>
          ))}
        </nav>

        {/* Desktop Actions */}
        <div className="hidden lg:flex items-center gap-3">
          {actions.map((action) => {
            const isPrimary = action.variant === "primary";
            return (
              <Button
                key={action.href}
                asChild
                variant={isPrimary ? "default" : "outline"}
                className={cn(
                  "rounded-full px-5 py-2 text-xs font-semibold uppercase tracking-wider h-10 transition-all",
                  isPrimary
                    ? "bg-primary text-white hover:bg-primary/90 shadow-xs"
                    : "border-border text-foreground hover:bg-muted"
                )}
              >
                <Link href={action.href}>{action.label}</Link>
              </Button>
            );
          })}
        </div>

        {/* Mobile Navigation Drawer */}
        <MobileNav links={links} actions={actions} />
      </div>
    </header>
  );
}
