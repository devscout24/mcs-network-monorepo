"use client";

import { useEffect, useState } from "react";
import { cn } from "@/lib/utils";
import {
  Carousel,
  CarouselContent,
  CarouselItem,
  CarouselNext,
  CarouselPrevious,
  type CarouselApi,
} from "@/components/ui/carousel";
import { HomepageServiceCard } from "@/components/homepage/service-card";
import type { HomepageServiceCardData } from "@/interface/homepage";

/**
 * Props for the {@link ServicesCarousel} component.
 */
export interface ServicesCarouselProps {
  /** Array of service card items to render. */
  services: readonly HomepageServiceCardData[];
  /** Optional custom class names for the container. */
  className?: string;
}

/**
 * Renders the Homepage services using the official shadcn/ui Carousel component.
 * Features touch swipe and card peek on mobile, navigation controls on tablet,
 * and seamlessly displays all 5 cards side by side on desktop.
 */
export function ServicesCarousel({
  services,
  className,
}: ServicesCarouselProps) {
  const [api, setApi] = useState<CarouselApi>();
  const [current, setCurrent] = useState(0);
  const [count, setCount] = useState(0);

  const isDesktopCentered = services.length > 0 && services.length < 5;
  const isTabletCentered = services.length > 0 && services.length < 3;
  const isMobileCentered = services.length === 1;

  useEffect(() => {
    if (!api) return;

    setCount(api.scrollSnapList().length);
    setCurrent(api.selectedScrollSnap());

    api.on("select", () => {
      setCurrent(api.selectedScrollSnap());
    });
  }, [api]);

  return (
    <div className={cn("relative w-full flex flex-col", className)}>
      <Carousel
        setApi={setApi}
        opts={{
          align: "start",
          loop: false,
        }}
        className="w-full relative"
      >
        <CarouselContent
          className={cn(
            "-ml-3 sm:-ml-4 lg:-ml-6",
            isDesktopCentered && "lg:justify-center",
            isTabletCentered && "md:justify-center",
            isMobileCentered && "justify-center"
          )}
        >
          {services.map((service) => (
            <CarouselItem
              key={service.id}
              className="pl-3 sm:pl-4 lg:pl-6 basis-[80%] min-[420px]:basis-[75%] sm:basis-[50%] md:basis-1/3 lg:basis-1/5"
            >
              <HomepageServiceCard service={service} />
            </CarouselItem>
          ))}
        </CarouselContent>

        {/* Previous & Next arrows for tablet screens (only when items overflow on tablet) */}
        {services.length > 3 && (
          <>
            <CarouselPrevious className="hidden md:flex lg:hidden -left-5 bg-white/90 shadow-md hover:bg-white text-foreground" />
            <CarouselNext className="hidden md:flex lg:hidden -right-5 bg-white/90 shadow-md hover:bg-white text-foreground" />
          </>
        )}
      </Carousel>

      {/* Mobile Pagination Dots (< md screens, only when items overflow on mobile) */}
      {services.length > 1 && (
        <div className="flex md:hidden items-center justify-center gap-2 mt-4 pt-1">
          {Array.from({ length: count }).map((_, index) => (
            <button
              key={index}
              type="button"
              onClick={() => api?.scrollTo(index)}
              aria-label={`Go to service slide ${index + 1}`}
              className={cn(
                "h-2 rounded-full transition-all duration-300",
                index === current
                  ? "w-6 bg-primary"
                  : "w-2 bg-slate-300 hover:bg-slate-400"
              )}
            />
          ))}
        </div>
      )}
    </div>
  );
}
