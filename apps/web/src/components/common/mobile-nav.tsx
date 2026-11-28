/**
 * @file src/components/common/mobile-nav.tsx
 * @description Interactive mobile navigation drawer for MCS Network.
 * Implements controlled sheet state, route change auto-dismissal,
 * link click closures, and scrollable container for compact mobile viewports.
 */

"use client";

import { useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Menu } from "lucide-react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from "@/components/ui/sheet";
import { BRAND_CONFIG, NAV_LINKS, NAV_ACTIONS } from "@/constants/navigation";
import type { NavLink, NavAction } from "@/interface/navigation";

export interface MobileNavProps {
  /** Optional override for navigation links. Defaults to {@link NAV_LINKS}. */
  links?: readonly NavLink[];
  /** Optional override for action buttons. Defaults to {@link NAV_ACTIONS}. */
  actions?: readonly NavAction[];
  /** Additional custom class names for the trigger container. */
  className?: string;
}

/**
 * Client component for the mobile navigation drawer.
 * Automatically closes upon link clicks, route changes, or backdrop interaction.
 */
export function MobileNav({
  links = NAV_LINKS,
  actions = NAV_ACTIONS,
  className,
}: MobileNavProps) {
  const [isOpen, setIsOpen] = useState<boolean>(false);
  const pathname = usePathname();
  const [prevPathname, setPrevPathname] = useState<string>(pathname);

  // Automatically close mobile menu whenever the active route changes
  if (pathname !== prevPathname) {
    setPrevPathname(pathname);
    setIsOpen(false);
  }

  const handleClose = () => {
    setIsOpen(false);
  };

  return (
    <div className={cn("flex items-center gap-2 lg:hidden", className)}>
      <Sheet open={isOpen} onOpenChange={setIsOpen}>
        <SheetTrigger asChild>
          <Button
            variant="ghost"
            size="icon"
            className="h-11 w-11 min-h-[44px] min-w-[44px] text-foreground cursor-pointer"
            aria-label="Open mobile menu"
          >
            <Menu className="h-6 w-6" />
          </Button>
        </SheetTrigger>

        <SheetContent
          side="right"
          className="w-[300px] sm:w-[350px] p-6 flex flex-col justify-between overflow-y-auto max-h-screen"
        >
          <div>
            <SheetHeader className="p-0 mb-6 text-left">
              <SheetTitle className="sr-only">Mobile Menu</SheetTitle>
              <Link
                href={BRAND_CONFIG.homeHref}
                onClick={handleClose}
                className="inline-block focus:outline-hidden focus:ring-2 focus:ring-primary rounded-lg"
                aria-label={BRAND_CONFIG.name}
              >
                <Image
                  src="/logo.png"
                  alt={BRAND_CONFIG.logoAlt}
                  width={130}
                  height={45}
                  className="h-9 w-auto object-contain"
                />
              </Link>
            </SheetHeader>

            <nav className="flex flex-col gap-4 mt-6" aria-label="Mobile Navigation">
              {links.map((item) => (
                <Link
                  key={item.href}
                  href={item.href}
                  onClick={handleClose}
                  className="min-h-[44px] flex items-center text-base font-semibold uppercase tracking-wider text-foreground hover:text-primary transition-colors py-2 border-b border-border/40 focus:outline-hidden focus:text-primary"
                >
                  {item.label}
                </Link>
              ))}
            </nav>
          </div>

          <div className="flex flex-col gap-3 pt-6 shrink-0">
            {actions.map((action) => {
              const isPrimary = action.variant === "primary";
              return (
                <Button
                  key={action.href}
                  asChild
                  variant={isPrimary ? "default" : "outline"}
                  className={cn(
                    "w-full rounded-full py-2.5 text-xs font-semibold uppercase tracking-wider h-11 cursor-pointer",
                    isPrimary
                      ? "bg-primary text-white hover:bg-primary/90 shadow-xs"
                      : "border-border text-foreground hover:bg-muted"
                  )}
                >
                  <Link href={action.href} onClick={handleClose}>
                    {action.label}
                  </Link>
                </Button>
              );
            })}
          </div>
        </SheetContent>
      </Sheet>
    </div>
  );
}
