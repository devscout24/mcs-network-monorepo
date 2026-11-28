<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @mixin \App\Models\Article
 */
class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'title' => (string) $this->title,
            'slug' => (string) $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'featured_image' => $this->resolveFeaturedImageUrl(),
            'imageSrc' => $this->resolveFeaturedImageUrl(),
            'author_name' => $this->author_name ?? 'MCS Network Team',
            'author' => [
                'name' => $this->author_name ?? 'MCS Network Team',
            ],
            'is_featured' => (bool) ($this->is_featured ?? false),
            'is_published' => (bool) $this->is_published,
            'published_at' => $this->published_at ? Carbon::parse($this->published_at)->toIso8601String() : null,
            'published_date_formatted' => $this->published_at ? Carbon::parse($this->published_at)->format('d M Y') : ($this->created_at ? Carbon::parse($this->created_at)->format('d M Y') : null),
            'date' => $this->published_at ? Carbon::parse($this->published_at)->format('d M Y') : ($this->created_at ? Carbon::parse($this->created_at)->format('d M Y') : null),
            'read_time' => max(1, (int) ceil(str_word_count(strip_tags($this->content ?? '')) / 200)) . ' min read',
            'readTime' => max(1, (int) ceil(str_word_count(strip_tags($this->content ?? '')) / 200)) . ' min read',
            'views_count' => (int) $this->views_count,
            'category' => ArticleCategoryResource::make($this->whenLoaded('category')),
            'created_at' => $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null,
            'updated_at' => $this->updated_at ? Carbon::parse($this->updated_at)->toIso8601String() : null,
        ];
    }

    /**
     * Resolve the full accessible URL for the featured image.
     */
    protected function resolveFeaturedImageUrl(): ?string
    {
        if (empty($this->featured_image)) {
            return null;
        }

        if (str_starts_with($this->featured_image, 'http://') || str_starts_with($this->featured_image, 'https://')) {
            return $this->featured_image;
        }

        if (str_starts_with($this->featured_image, '/')) {
            return $this->featured_image;
        }

        return asset('storage/' . ltrim($this->featured_image, '/'));
    }
}
