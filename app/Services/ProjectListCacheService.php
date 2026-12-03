<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ProjectListCacheService
{
    private const CACHE_PREFIX = 'projects:list:v1';

    private const CACHE_TTL = 2; // minutes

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

    public function pageIdsKey(int $userId, int $page): string
    {
        return sprintf(
            '%s:%d:%s:page:%d',
            self::CACHE_PREFIX,
            $userId,
            $this->version($userId),
            $page
        );
    }

    public function countKey(int $userId): string
    {
        return sprintf(
            '%s:%d:%s:count',
            self::CACHE_PREFIX,
            $userId,
            $this->version($userId)
        );
    }

    public function ttl(): int
    {
        return self::CACHE_TTL;
    }

    public function invalidate(int $userId): void
    {
        Cache::forever(
            $this->versionKey($userId),
            (string) Str::uuid()
        );
    }

    public function allIdsKey(int $userId): string
    {
        return sprintf(
            '%s:%d:%s:all',
            self::CACHE_PREFIX,
            $userId,
            $this->version($userId)
        );
    }
}
