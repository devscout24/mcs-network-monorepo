import { cn } from "@/lib/utils";
import { ABOUT_STATS } from "@/constants/about";
import type { StatItem } from "@/interface/about";

/**
 * Props for the {@link StatsRow} component.
 */
export interface StatsRowProps {
  /** Array of metric stats. Defaults to {@link ABOUT_STATS}. */
  stats?: readonly StatItem[];
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the full-width stats strip on the About Us page.
 * Implements Figma node 502:6635 with soft mint-green background and prominent primary metrics.
 */
export function StatsRow({ stats = ABOUT_STATS, className }: StatsRowProps) {
  return (
    <section className={cn("w-full bg-primary/10 py-12 sm:py-16 md:py-20", className)}>
      <div className="section-container px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-8 sm:gap-12 text-center">
          {stats.map((stat) => (
            <div key={stat.id} className="flex flex-col items-center">
              <span className="text-3xl sm:text-4xl md:text-5xl font-black tracking-tight text-primary leading-none">
                {stat.value}
              </span>
              <span className="mt-3 text-xs sm:text-sm font-bold uppercase tracking-wider text-foreground/80">
                {stat.label}
              </span>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
