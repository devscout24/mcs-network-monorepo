import Image from "next/image";
import { cn } from "@/lib/utils";
import { ABOUT_STORY } from "@/constants/about";
import type { StoryContent } from "@/interface/about";

/**
 * Props for the {@link StorySection} component.
 */
export interface StorySectionProps {
  /** Story content configuration. Defaults to {@link ABOUT_STORY}. */
  story?: StoryContent;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Server component that renders the narrative story section on the About Us page.
 * Implements Figma node 502:6626 with original team photography and company mission.
 */
export function StorySection({
  story = ABOUT_STORY,
  className,
}: StorySectionProps) {
  return (
    <section className={cn("w-full py-16 sm:py-20 lg:py-24 bg-background", className)}>
      <div className="section-container px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-16 items-center">
          {/* Left Column: High-Res Team Photography */}
          <div className="lg:col-span-6 relative aspect-3/2 sm:aspect-16/10 lg:aspect-3/2 w-full rounded-3xl overflow-hidden shadow-sm bg-muted">
            <Image
              src={story.imageSrc}
              alt={story.imageAlt}
              fill
              className="object-cover"
              sizes="(max-width: 1024px) 100vw, 50vw"
              priority
            />
          </div>

          {/* Right Column: Narrative Copy */}
          <div className="lg:col-span-6 flex flex-col gap-6">
            <h2 className="text-3xl sm:text-4xl lg:text-[42px] font-extrabold tracking-tight text-foreground leading-[1.15]">
              {story.title}
            </h2>
            <div className="flex flex-col gap-5 text-base sm:text-lg text-muted-foreground leading-relaxed">
              {story.paragraphs.map((para, idx) => (
                <p key={idx}>{para}</p>
              ))}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
