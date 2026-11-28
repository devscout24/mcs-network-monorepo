import Image from "next/image";
import Link from "next/link";
import { ChevronRight } from "lucide-react";
import { cn } from "@/lib/utils";
import type { HomepageServiceCardData } from "@/interface/homepage";

/**
 * Props for the {@link HomepageServiceCard} component.
 */
export interface HomepageServiceCardProps {
  /** Service card data properties. */
  service: HomepageServiceCardData;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders a dynamic, CMS-ready service card for the homepage.
 * Displays photo background with dark overlay, and real HTML text (title, description,
 * CTA link, and circular arrow button) rendered separately above the image.
 */
export function HomepageServiceCard({
  service,
  className,
}: HomepageServiceCardProps) {
  return (
    <Link
      href={service.href}
      className={cn(
        "group relative flex flex-col justify-between overflow-hidden rounded-2xl bg-slate-950 h-[370px] sm:h-[400px] md:h-auto md:aspect-[326/500] w-full text-white shadow-md transition-all duration-300 hover:-translate-y-1.5 hover:shadow-2xl focus:outline-hidden focus:ring-2 focus:ring-primary",
        className
      )}
    >
      {/* Background Photography */}
      <Image
        src={service.imageSrc}
        alt={`${service.title} - ${service.description}`}
        fill
        className="object-cover transition-transform duration-500 group-hover:scale-105"
        sizes="(max-width: 768px) 300px, (max-width: 1024px) 33vw, 20vw"
      />

      {/* Dark Vignette / Gradient Overlay to ensure text readability */}
      <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-black/75 transition-opacity duration-300 group-hover:from-black/90 group-hover:to-black/80" />

      {/* Top Content: Title & Description (rendered separately above image) */}
      <div className="relative z-10 flex flex-col gap-2 p-5 sm:p-6">
        <h3 className="font-bold text-lg sm:text-xl text-white tracking-tight leading-snug">
          {service.title}
        </h3>
        <p className="text-xs sm:text-sm text-white/90 leading-relaxed line-clamp-3">
          {service.description}
        </p>
      </div>

      {/* Bottom Content: Interactive CTA & Circular Arrow */}
      <div className="relative z-10 flex items-center justify-between p-5 sm:p-6 mt-auto pt-0">
        <span className="text-xs sm:text-sm font-semibold text-white group-hover:text-primary transition-colors">
          {service.ctaText}
        </span>
        <div className="h-8 w-8 rounded-full border border-white/40 flex items-center justify-center text-white bg-white/10 backdrop-blur-xs group-hover:bg-primary group-hover:border-primary transition-all">
          <ChevronRight className="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
        </div>
      </div>
    </Link>
  );
}
