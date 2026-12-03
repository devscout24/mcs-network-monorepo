<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FrontendRevalidationService
{
    protected static function frontendUrl(): string
    {
        return rtrim((string) (config('services.frontend_url') ?: env('FRONTEND_URL', 'http://localhost:3000')), '/');
    }

    protected static function secret(): string
    {
        return (string) (config('services.revalidate_secret') ?: env('REVALIDATE_SECRET', 'mcs-network-revalidate-secret'));
    }

    protected static function purgeTag(string $tag): void
    {
        $url = self::frontendUrl();
        $secret = self::secret();
        $response = Http::timeout(5)
            ->withHeaders(['x-revalidate-secret' => $secret])
            ->post("{$url}/api/revalidate?secret={$secret}&tag={$tag}");

        if (!$response->successful()) {
            Log::warning("Frontend revalidation failed for tag '{$tag}'", [
                'status' => $response->status(),
                'body' => $response->body(),
                'frontend_url' => $url,
            ]);
        }
    }

    protected static function purgePath(string $path): void
    {
        $url = self::frontendUrl();
        $secret = self::secret();
        $response = Http::timeout(5)
            ->withHeaders(['x-revalidate-secret' => $secret])
            ->post("{$url}/api/revalidate?secret={$secret}&path={$path}");

        if (!$response->successful()) {
            Log::warning("Frontend revalidation failed for path '{$path}'", [
                'status' => $response->status(),
                'body' => $response->body(),
                'frontend_url' => $url,
            ]);
        }
    }

    /**
     * Purge Next.js ISR cache for news articles.
     */
    public static function revalidateNews(?string $slug = null): void
    {
        try {
            self::purgeTag('news-articles');
            self::purgeTag('news-featured');
            self::purgeTag('news-categories');
            self::purgePath('/news');

            if ($slug) {
                self::purgePath("/news/{$slug}");
            }
        } catch (\Throwable $e) {
            Log::info("Frontend revalidation (news): " . $e->getMessage());
        }
    }

    /**
     * Purge Next.js ISR cache for a CMS page (home, about, services, contact, etc.).
     */
    public static function revalidatePage(string $slug): void
    {
        try {
            self::purgeTag("cms-page:{$slug}");

            $pathMap = [
                'home' => '/',
                'about' => '/about-us',
                'services' => '/services',
                'contact' => '/contact',
                'engineer-training' => '/engineer-training',
                'engineer-application' => '/engineer-application',
            ];

            if (isset($pathMap[$slug])) {
                self::purgePath($pathMap[$slug]);
            } else {
                self::purgeTag('cms-page:dynamic');
                self::purgeTag('cms-page:legal');
                self::purgeTag('cms-pages:list');
                self::purgePath("/{$slug}");
            }
        } catch (\Throwable $e) {
            Log::info("Frontend revalidation (page:{$slug}): " . $e->getMessage());
        }
    }

    /**
     * Purge Next.js ISR cache for services catalog.
     */
    public static function revalidateServices(): void
    {
        try {
            self::purgeTag('cms-page:home');
            self::purgeTag('cms-page:services');
            self::purgeTag('cms-global');
            self::purgeTag('services:booking');
            self::purgePath('/services');
            self::purgePath('/booking');
            self::purgePath('/');
        } catch (\Throwable $e) {
            Log::info("Frontend revalidation (services): " . $e->getMessage());
        }
    }

    /**
     * Purge Next.js ISR cache for global layout (header/footer).
     */
    public static function revalidateGlobal(): void
    {
        try {
            self::purgeTag('cms-global');
        } catch (\Throwable $e) {
            Log::info("Frontend revalidation (global): " . $e->getMessage());
        }
    }

    /**
     * Purge Next.js ISR cache for public reviews.
     */
    public static function revalidateReviews(): void
    {
        try {
            self::purgeTag('reviews:public');
            self::purgePath('/reviews');
        } catch (\Throwable $e) {
            Log::info("Frontend revalidation (reviews): " . $e->getMessage());
        }
    }

    /**
     * Nuclear option: purge all frontend ISR caches.
     * Use for platform settings or broad changes.
     */
    public static function revalidateAll(): void
    {
        try {
            $tags = [
                'cms-page:home', 'cms-page:about', 'cms-page:services',
                'cms-page:contact', 'cms-page:engineer-training',
                'cms-page:engineer-application', 'cms-page:dynamic',
                'cms-page:legal', 'cms-pages:list', 'cms-global',
                'services:booking', 'reviews:public',
                'news-articles', 'news-featured', 'news-categories',
            ];

            foreach ($tags as $tag) {
                self::purgeTag($tag);
            }

            $paths = ['/', '/about-us', '/services', '/contact',
                '/engineer-training', '/engineer-application',
                '/reviews', '/news'];

            foreach ($paths as $path) {
                self::purgePath($path);
            }
        } catch (\Throwable $e) {
            Log::info("Frontend revalidation (all): " . $e->getMessage());
        }
    }
}
