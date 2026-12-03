<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DashboardCacheService
{
    private const CACHE_PREFIX = 'dashboard:user:v1';

    private const STATS_TTL = 3; // minutes

    private const RECENT_PROJECTS_TTL = 5; // minutes

    private function versionKey(int $userId): string
    {
        return self::CACHE_PREFIX.":{$userId}:version";
    }

    private function version(int $userId): string
    {
        return Cache::rememberForever(
            $this->versionKey($userId),
            fn () => (string) Str::uuid()
        );
    }

    public function statsKey(int $userId): string
    {
        return sprintf(
            '%s:%d:%s:stats',
            self::CACHE_PREFIX,
            $userId,
            $this->version($userId)
        );
    }

    public function recentProjectsKey(int $userId): string
    {
        return sprintf(
            '%s:%d:%s:recent-projects',
            self::CACHE_PREFIX,
            $userId,
            $this->version($userId)
        );
    }

    public function statsTtl(): int
    {
        return self::STATS_TTL;
    }

    public function recentProjectsTtl(): int
    {
        return self::RECENT_PROJECTS_TTL;
    }

    public function invalidate(int $userId): void
    {
        Cache::forever(
            $this->versionKey($userId),
            (string) Str::uuid()
        );
    }
}
