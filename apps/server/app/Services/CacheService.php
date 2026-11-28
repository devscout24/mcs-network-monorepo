<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;

class CacheService
{
    const SERVICES_KEY = 'mcs:public:services:all';
    const CATEGORIES_KEY = 'mcs:public:categories:all';
    const ARTICLES_PREFIX = 'mcs:public:articles:page:';

    /**
     * Get all active services with checklists, cached for 1 hour.
     */
    public function getActiveServices()
    {
        return Cache::remember(self::SERVICES_KEY, 3600, function () {
            $services = Service::where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            return \App\Http\Resources\ServiceResource::collection($services)->resolve();
        });
    }

    /**
     * Invalidate cached services.
     */
    public function flushServices(): void
    {
        Cache::forget(self::SERVICES_KEY);
    }

    /**
     * Get news categories, cached for 24 hours.
     */
    public function getCategories()
    {
        return Cache::remember(self::CATEGORIES_KEY, 86400, function () {
            return ArticleCategory::withCount('articles')->orderBy('name')->get()->toArray();
        });
    }

    /**
     * Invalidate cached categories.
     */
    public function flushCategories(): void
    {
        Cache::forget(self::CATEGORIES_KEY);
    }

    /**
     * Clear all marketing content caches.
     */
    public function flushAll(): void
    {
        $this->flushServices();
        $this->flushCategories();
    }
}
