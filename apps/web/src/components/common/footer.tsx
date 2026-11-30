import Image from "next/image";
import Link from "next/link";
import { cn } from "@/lib/utils";
import {
  FOOTER_QUICK_LINKS,
  FOOTER_SERVICES_LINKS,
  FOOTER_CONTACT,
  FOOTER_LEGAL_LINKS,
  FOOTER_SOCIAL_LINKS,
  FOOTER_CONFIG,
} from "@/constants/footer";
import type {
  FooterColumn,
  FooterContactInfo,
  FooterLink,
  FooterSocialLinks,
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
  /** Social media URLs (Facebook / Instagram). */
  socialLinks?: FooterSocialLinks;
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
  socialLinks = FOOTER_SOCIAL_LINKS,
  description = FOOTER_CONFIG.description,
  copyright = FOOTER_CONFIG.copyright,
  className,
}: FooterProps) {
  const facebookUrl = socialLinks?.facebook?.trim() || FOOTER_SOCIAL_LINKS.facebook;
  const instagramUrl = socialLinks?.instagram?.trim() || FOOTER_SOCIAL_LINKS.instagram;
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
            {(facebookUrl || instagramUrl) && (
              <div className="flex items-center gap-3 pt-1" aria-label="Social media">
                {facebookUrl && (
                  <a
                    href={facebookUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="MCS Network on Facebook"
                    className="inline-flex items-center justify-center h-10 w-10 rounded-full bg-white/10 text-white hover:bg-primary hover:text-white transition-colors"
                  >
                    <svg className="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                      <path d="M22 12.07C22 6.51 17.52 2 12 2S2 6.51 2 12.07c0 5.02 3.66 9.18 8.44 9.93v-7.03H7.9v-2.9h2.54V9.85c0-2.52 1.49-3.91 3.78-3.91 1.09 0 2.24.2 2.24.2v2.47h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.78l-.44 2.9h-2.34V22c4.78-.75 8.43-4.91 8.43-9.93Z" />
                    </svg>
                  </a>
                )}
                {instagramUrl && (
                  <a
                    href={instagramUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="MCS Network on Instagram"
                    className="inline-flex items-center justify-center h-10 w-10 rounded-full bg-white/10 text-white hover:bg-primary hover:text-white transition-colors"
                  >
                    <svg className="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                      <path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.43.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23a3.7 3.7 0 0 1-.9 1.38 3.7 3.7 0 0 1-1.38.9c-.43.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.43-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.43-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16ZM12 0C8.74 0 8.33.01 7.05.07 5.78.13 4.9.33 4.14.63a5.88 5.88 0 0 0-2.12 1.39A5.88 5.88 0 0 0 .63 4.14C.33 4.9.13 5.78.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.06 1.27.26 2.15.56 2.91.31.79.72 1.46 1.39 2.12a5.88 5.88 0 0 0 2.12 1.39c.76.3 1.64.5 2.91.56 1.28.06 1.69.07 4.95.07s3.67-.01 4.95-.07c1.27-.06 2.15-.26 2.91-.56a5.88 5.88 0 0 0 2.12-1.39 5.88 5.88 0 0 0 1.39-2.12c.3-.76.5-1.64.56-2.91.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.06-1.27-.26-2.15-.56-2.91a5.88 5.88 0 0 0-1.39-2.12A5.88 5.88 0 0 0 19.86.63c-.76-.3-1.64-.5-2.91-.56C15.67.01 15.26 0 12 0Zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32Zm0 10.16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm7.85-10.41a1.44 1.44 0 1 1-2.88 0 1.44 1.44 0 0 1 2.88 0Z" />
                    </svg>
                  </a>
                )}
              </div>
            )}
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
