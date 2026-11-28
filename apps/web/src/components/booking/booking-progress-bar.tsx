/**
 * @file src/components/booking/booking-progress-bar.tsx
 * @description 4-step segmented progress indicator matching Figma node-id=169-205.
 */

import { cn } from "@/lib/utils";

export interface BookingProgressBarProps {
  currentStep: number;
  totalSegments?: number;
  className?: string;
}

/**
 * Renders the 4 segmented progress indicator lines for the booking wizard.
 */
export function BookingProgressBar({
  currentStep,
  totalSegments = 5,
  className,
}: BookingProgressBarProps) {
  return (
    <div
      role="progressbar"
      aria-valuenow={Math.min(currentStep, totalSegments)}
      aria-valuemin={1}
      aria-valuemax={totalSegments}
      aria-label={`Booking Step ${currentStep} of ${totalSegments}`}
      className={cn("flex items-center justify-center gap-2 max-w-[344px] w-full mx-auto my-6", className)}
    >
      {Array.from({ length: totalSegments }).map((_, idx) => {
        const segmentNumber = idx + 1;
        const isCompletedOrCurrent = segmentNumber <= currentStep;

        return (
          <div
            key={segmentNumber}
            className={cn(
              "h-1 flex-1 rounded-full transition-colors duration-300",
              isCompletedOrCurrent ? "bg-primary" : "bg-slate-200 dark:bg-slate-700"
            )}
          />
        );
      })}
    </div>
  );
}
