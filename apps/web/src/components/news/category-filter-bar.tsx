"use client";

import { useState } from "react";
import { cn } from "@/lib/utils";
import { NEWS_CATEGORIES } from "@/constants/news";

/**
 * Props for the {@link CategoryFilterBar} component.
 */
export interface CategoryFilterBarProps {
  /** Array of category strings. Defaults to {@link NEWS_CATEGORIES}. */
  categories?: readonly string[];
  /** Default active category. */
  defaultCategory?: string;
  /** Optional callback fired when user selects a category. */
  onSelectCategory?: (category: string) => void;
  /** Optional custom class names. */
  className?: string;
}

/**
 * Client component that renders horizontal category filter pill tabs.
 * Allows filtering of news articles with active state styling.
 */
export function CategoryFilterBar({
  categories = NEWS_CATEGORIES,
  defaultCategory = "All Posts",
  onSelectCategory,
  className,
}: CategoryFilterBarProps) {
  const [selected, setSelected] = useState(defaultCategory);

  const handleSelect = (category: string) => {
    setSelected(category);
    onSelectCategory?.(category);
  };

  return (
    <div
      className={cn(
        "flex flex-wrap items-center gap-2.5 py-4 overflow-x-auto no-scrollbar",
        className
      )}
      role="tablist"
      aria-label="Article categories"
    >
      {categories.map((category) => {
        const isActive = selected === category;
        return (
          <button
            key={category}
            role="tab"
            aria-selected={isActive}
            onClick={() => handleSelect(category)}
            className={cn(
              "rounded-full px-5 py-2 text-xs font-semibold tracking-wider transition-all duration-200 focus:outline-hidden focus:ring-2 focus:ring-primary",
              isActive
                ? "bg-foreground text-background shadow-xs"
                : "bg-card border border-border text-muted-foreground hover:border-foreground/30 hover:text-foreground"
            )}
          >
            {category}
          </button>
        );
      })}
    </div>
  );
}
