import { cn } from "@/lib/utils";
import type { TrainingStepItem } from "@/interface/training";

/**
 * Props for the {@link HowToStepCard} component.
 */
export interface HowToStepCardProps {
  /** Step data item containing stepNumber, title, and description. */
  step: TrainingStepItem;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders a numbered progression step card.
 * Implements Figma node 502:6429 on the Engineer Training page in "How to Get Started".
 */
export function HowToStepCard({ step, className }: HowToStepCardProps) {
  return (
    <div
      className={cn(
        "flex flex-col items-start rounded-2xl bg-card border border-border/80 p-7 sm:p-8 shadow-xs hover:shadow-md transition-all duration-200 h-full",
        className
      )}
    >
      {/* 40x40 Number Badge (Figma node 502:6430: Solid Black Circle with White Text) */}
      <div className="flex h-10 w-10 items-center justify-center rounded-full bg-foreground text-background text-base font-bold shrink-0">
        {step.stepNumber}
      </div>

      {/* Title (Figma node 502:6432) */}
      <h3 className="mt-6 text-xl font-bold text-foreground leading-snug">
        {step.title}
      </h3>

      {/* Description (Figma node 502:6433) */}
      <p className="mt-2.5 text-sm sm:text-base text-muted-foreground leading-relaxed">
        {step.description}
      </p>
    </div>
  );
}
