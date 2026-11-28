"use client";

import { useState } from "react";
import { CategoryFilterBar } from "@/components/news/category-filter-bar";
import { FeaturedPostCard } from "@/components/news/featured-post-card";
import { PostCard } from "@/components/news/post-card";
import {
  FEATURED_POST,
  RECENT_POSTS,
  NEWS_CATEGORIES,
} from "@/constants/news";
import type { BlogPost } from "@/interface/news";

/**
 * Props for the {@link NewsFeed} component.
 */
export interface NewsFeedProps {
  /** Featured hero article. Defaults to {@link FEATURED_POST}. */
  featuredPost?: BlogPost;
  /** Collection of latest posts. Defaults to {@link RECENT_POSTS}. */
  posts?: readonly BlogPost[];
  /** Category list. Defaults to {@link NEWS_CATEGORIES}. */
  categories?: readonly string[];
}

/**
 * Client component that manages category filtering and renders the featured article
 * and responsive 3-column articles grid.
 * Implements interactive news feed from Figma node 817:79.
 */
export function NewsFeed({
  featuredPost = FEATURED_POST,
  posts = RECENT_POSTS,
  categories = NEWS_CATEGORIES,
}: NewsFeedProps) {
  const [activeCategory, setActiveCategory] = useState("All Posts");

  const filteredPosts = (
    activeCategory === "All Posts"
      ? posts
      : posts.filter(
          (p) => p.category === activeCategory || p.categorySlug === activeCategory
        )
  ).filter((p) => p.isPublished !== false);

  const showFeatured =
    Boolean(featuredPost) &&
    featuredPost.isPublished !== false &&
    (activeCategory === "All Posts" ||
      featuredPost.category === activeCategory ||
      featuredPost.categorySlug === activeCategory);

  return (
    <div className="flex flex-col gap-6 sm:gap-8">
      {/* 1. Category Filter Tabs */}
      <div className="flex justify-start overflow-x-auto no-scrollbar -mb-2">
        <CategoryFilterBar
          categories={categories}
          defaultCategory={activeCategory}
          onSelectCategory={setActiveCategory}
        />
      </div>

      {/* 2. Featured Post Card */}
      {showFeatured && (
        <div>
          <FeaturedPostCard post={featuredPost} />
        </div>
      )}

      {/* 3. Latest Articles Grid (Figma node 817:79: 3 columns) */}
      <div className="mt-4 sm:mt-6">
        <h2 className="text-xl sm:text-2xl font-bold tracking-tight text-foreground mb-6">
          Latest Articles
        </h2>
        {filteredPosts.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
            {filteredPosts.map((post) => (
              <PostCard key={post.slug} post={post} />
            ))}
          </div>
        ) : (
          <div className="rounded-2xl border border-dashed border-border p-12 text-center text-muted-foreground text-sm">
            No articles found for &quot;{activeCategory}&quot;.
          </div>
        )}
      </div>
    </div>
  );
}
