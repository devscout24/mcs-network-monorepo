<?php

namespace App\Models;

use App\Services\FrontendRevalidationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(function (Article $article) {
            FrontendRevalidationService::revalidateNews($article->slug);
        });

        static::deleted(function (Article $article) {
            FrontendRevalidationService::revalidateNews($article->slug);
        });
    }

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'author_name',
        'is_featured',
        'is_published',
        'published_at',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    /**
     * Scope a query to only include featured articles.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Atomically set an article as the single featured article.
     */
    public static function setSingleFeatured(int $articleId, bool $isFeatured = true): void
    {
        if ($isFeatured) {
            static::where('id', '!=', $articleId)->where('is_featured', true)->update(['is_featured' => false]);
            static::where('id', $articleId)->update(['is_featured' => true]);
        } else {
            static::where('id', $articleId)->update(['is_featured' => false]);
        }
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }
}
