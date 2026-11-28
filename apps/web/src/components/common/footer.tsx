import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import {
  FOOTER_QUICK_LINKS,
  FOOTER_SERVICES_LINKS,
  FOOTER_CONTACT,
  FOOTER_LEGAL_LINKS,
  FOOTER_CONFIG,
} from "@/constants/footer";
import type {
  FooterColumn,
  FooterContactInfo,
  FooterLink,
} from "@/interface/footer";
import { BRAND_CONFIG } from "@/constants/navigation";

/**
 * Props for the {@link Footer} component.
 */
export interface FooterProps {
  /** Quick links column configuration. */
  quickLinks?: FooterColumn;
  /** Services links column configuration. */
  servicesLinks?: FooterColumn;
  /** Contact information configuration. */
  contactInfo?: FooterContactInfo;
  /** Legal links array. */
  legalLinks?: readonly FooterLink[];
  /** Short brand description for column 1. */
  description?: string;
  /** Copyright notice text. */
  copyright?: string;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the comprehensive 4-column dark site footer.
 * Appears on every public page across the application.
 */
export function Footer({
  quickLinks = FOOTER_QUICK_LINKS,
  servicesLinks = FOOTER_SERVICES_LINKS,
  contactInfo = FOOTER_CONTACT,
  legalLinks = FOOTER_LEGAL_LINKS,
  description = FOOTER_CONFIG.description,
  copyright = FOOTER_CONFIG.copyright,
  className,
}: FooterProps) {
  return (
    <footer
      className={cn(
        "w-full bg-secondary text-white pt-16 pb-12 mt-auto border-t border-secondary",
        className
      )}
    >
      <div className="section-container px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4 pb-12 border-b border-white/10">
          {/* Column 1: Brand & Description */}
          <div className="flex flex-col gap-4">
            <Link
              href={BRAND_CONFIG.homeHref}
              className="inline-block focus:outline-hidden focus:ring-2 focus:ring-primary rounded-lg"
              aria-label={BRAND_CONFIG.name}
            >
              <Image
                src="/logo.png"
                alt={BRAND_CONFIG.logoAlt}
                width={388}
                height={350}
                className="w-36 sm:w-44 lg:w-[194px] h-auto object-contain"
              />
            </Link>
            <p className="text-sm text-white/75 max-w-xs leading-relaxed">
              {description}
            </p>
          </div>

          {/* Column 2: Quick Links */}
          <div className="flex flex-col gap-3">
            <h3 className="text-sm font-bold uppercase tracking-wider text-white">
              {quickLinks.title}
            </h3>
            <ul className="flex flex-col gap-1">
              {quickLinks.links.map((link) => (
                <li key={link.href}>
                  <Link
                    href={link.href}
                    className="inline-flex items-center min-h-[44px] py-1 text-sm text-white/70 hover:text-emerald-400 transition-colors"
                  >
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 3: Services */}
          <div className="flex flex-col gap-3">
            <h3 className="text-sm font-bold uppercase tracking-wider text-white">
              {servicesLinks.title}
            </h3>
            <ul className="flex flex-col gap-1">
              {servicesLinks.links.map((link) => (
                <li key={link.href}>
                  <Link
                    href={link.href}
                    className="inline-flex items-center min-h-[44px] py-1 text-sm text-white/70 hover:text-emerald-400 transition-colors"
                  >
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 4: Contact Us */}
          <div className="flex flex-col gap-3">
            <h3 className="text-sm font-bold uppercase tracking-wider text-white">
              {contactInfo.title}
            </h3>
            <div className="flex flex-col gap-1 text-sm text-white/70">
              <Link
                href={`tel:${contactInfo.phone.replace(/\s+/g, "")}`}
                className="inline-flex items-center min-h-[44px] py-1 hover:text-emerald-400 transition-colors"
              >
                {contactInfo.phone}
              </Link>
              <Link
                href={`mailto:${contactInfo.email}`}
                className="inline-flex items-center min-h-[44px] py-1 hover:text-emerald-400 transition-colors"
              >
                {contactInfo.email}
              </Link>
              <span className="inline-flex items-center min-h-[44px] text-white/50">{contactInfo.coverage}</span>
              {contactInfo.address && (
                <address className="not-italic text-sm text-white/70 pt-2 border-t border-white/10 space-y-0.5">
                  {Array.isArray(contactInfo.address) ? (
                    contactInfo.address.map((line, idx) => (
                      <span key={idx} className="block">
                        {line}
                      </span>
                    ))
                  ) : (
                    <span className="whitespace-pre-line block">
                      {contactInfo.address}
                    </span>
                  )}
                </address>
              )}
            </div>
          </div>
        </div>

        {/* Bottom Bar: Copyright & Legal */}
        <div className="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/60">
          <p>{copyright}</p>
          <div className="flex items-center gap-3">
            {legalLinks.map((link, idx) => (
              <span key={link.href} className="flex items-center gap-3">
                {idx > 0 && <span className="h-1 w-1 rounded-full bg-white/40" aria-hidden="true" />}
                <Link
                  href={link.href}
                  className="inline-flex items-center min-h-[44px] py-1 hover:text-white transition-colors"
                >
                  {link.label}
                </Link>
              </span>
            ))}
          </div>
        </div>
      </div>
    </footer>
  );
}
