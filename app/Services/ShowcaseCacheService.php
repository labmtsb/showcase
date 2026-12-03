<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ShowcaseCacheService
{
    /**
     * Prefix cache showcase
     */
    private const CACHE_PREFIX = 'showcase:public:v3';

    /**
     * Cache version key
     */
    private const VERSION_KEY = self::CACHE_PREFIX.':version';

    /**
     * Durase cache halaman dalam menit
     */
    private const CACHE_TTL = 10;

    /**
     * Mendapatkan versi cache saat ini
     */
    public function version(): string
    {
        return Cache::remember(
            self::VERSION_KEY,
            now()->addYear(),
            fn () => (string) Str::uuid()
        );
    }

    /**
     * Membentuk cache key berdasarkan halaman
     */
    public function pageCacheKey(int $page): string
    {
        return sprintf(
            '%s:%s:page:%d',
            self::CACHE_PREFIX,
            $this->version(),
            $page
        );
    }

    /**
     * Menghapus seluruh cache Showcase secara logis
     * dengan memperbarui versi cache
     */
    public function invalidate(): void
    {
        Cache::forever(
            self::VERSION_KEY,
            (string) Str::uuid()
        );
    }

    /**
     * Mendapatkan durasi cahce dalam menit
     */
    public function cacheTtl(): int
    {
        return self::CACHE_TTL;
    }
}
