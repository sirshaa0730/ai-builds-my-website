<?php

namespace App\Modules\Publishing\Services;

use App\Modules\Website\Models\Website;
use Illuminate\Support\Str;

class PublicSlugService
{
    /**
     * Slugs reserved for system routes, assets, and platform paths.
     *
     * @var list<string>
     */
    public const array RESERVED_SLUGS = [
        'admin',
        'api',
        'app',
        'assets',
        'auth',
        'build',
        'businesses',
        'create',
        'dashboard',
        'edit',
        'health',
        'home',
        'index',
        'login',
        'logout',
        'media',
        'new',
        'preview',
        'public',
        'register',
        'robots',
        'settings',
        'sites',
        'sitemap',
        'storage',
        'up',
        'user',
        'users',
        'verification',
        'website',
        'www',
    ];

    public function isValidFormat(string $slug): bool
    {
        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1
            && strlen($slug) >= 2
            && strlen($slug) <= 100;
    }

    public function isReserved(string $slug): bool
    {
        return in_array(strtolower(trim($slug)), self::RESERVED_SLUGS, true);
    }

    public function isAvailable(string $slug, ?int $ignoreWebsiteId = null): bool
    {
        $normalized = strtolower(trim($slug));

        if (! $this->isValidFormat($normalized) || $this->isReserved($normalized)) {
            return false;
        }

        return ! Website::query()
            ->where('slug', $normalized)
            ->when($ignoreWebsiteId !== null, fn ($q) => $q->where('id', '!=', $ignoreWebsiteId))
            ->exists();
    }

    public function generateSafeUniqueSlug(string $source, ?int $ignoreWebsiteId = null): string
    {
        $baseSlug = Str::slug($source);
        $baseSlug = Str::limit($baseSlug, 85, '');
        $baseSlug = trim($baseSlug, '-');

        if ($baseSlug === '' || strlen($baseSlug) < 2) {
            $baseSlug = 'site';
        }

        if ($this->isReserved($baseSlug)) {
            $baseSlug = "{$baseSlug}-site";
        }

        $candidate = $baseSlug;
        $suffix = 2;

        while (! $this->isAvailable($candidate, $ignoreWebsiteId)) {
            $candidate = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }
}
