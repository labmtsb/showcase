<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectStorageService
{
    /**
     * Mendapatkan nama Redis cache store.
     */
    private function cacheStore()
    {
        return Cache::store(
            config('project-storage.cache_store', 'redis')
        );
    }

    /**
     * Membuat cache key berdasarkan user.
     */
    private function cacheKey(User $user): string
    {
        $prefix = config(
            'project-storage.cache_prefix',
            'project-storage'
        );

        return "{$prefix}:user:{$user->id}:used-bytes";
    }

    /**
     * Mendapatkan batas storage dalam bytes.
     */
    public function limitBytes(): int
    {
        return max(
            0,
            (int) config('project-storage.limit_mb', 128)
        ) * 1024 * 1024;
    }

    /**
     * Mendapatkan penggunaan storage dari Redis.
     *
     * Jika cache tidak tersedia, data diambil dari MySQL
     * kemudian disimpan kembali ke Redis.
     */
    public function usedBytes(User $user): int
    {
        return (int) $this->cacheStore()->remember(
            $this->cacheKey($user),
            now()->addSeconds(
                max(1, (int) config('project-storage.cache_ttl', 300))
            ),
            fn () => User::query()
                ->whereKey($user->id)
                ->value('storage_used_bytes') ?? 0
        );
    }

    /**
     * Mendapatkan informasi penggunaan storage.
     */
    public function usage(User $user): array
    {
        $usedBytes = $this->usedBytes($user);

        $isUnlimited = $user->role === 'admin';

        $limitBytes = $isUnlimited
            ? null
            : $this->limitBytes();

        $remainingBytes = $isUnlimited
            ? null
            : max(0, $limitBytes - $usedBytes);

        $percentage = $isUnlimited || $limitBytes <= 0
            ? 0
            : min(100, round(($usedBytes / $limitBytes) * 100, 2));

        return [
            'is_unlimited' => $isUnlimited,

            // Nilai dalam bytes
            'used_bytes' => $usedBytes,
            'limit_bytes' => $limitBytes,
            'remaining_bytes' => $remainingBytes,

            // Persentase penggunaan
            'percentage' => $percentage,

            // Nilai yang sudah diformat
            'used_formatted' => $this->formatBytes($usedBytes),

            'limit_formatted' => $isUnlimited
                ? 'Unlimited'
                : $this->formatBytes($limitBytes),

            'remaining_formatted' => $isUnlimited
                ? 'Unlimited'
                : $this->formatBytes($remainingBytes),

            // Alias untuk kompatibilitas tampilan sebelumnya
            'used' => $this->formatBytes($usedBytes),

            'limit' => $isUnlimited
                ? 'Unlimited'
                : $this->formatBytes($limitBytes),

            'remaining' => $isUnlimited
                ? 'Unlimited'
                : $this->formatBytes($remainingBytes),
        ];
    }

    /**
     * Melakukan reservasi kapasitas storage.
     *
     * Reservasi dilakukan langsung di MySQL menggunakan
     * atomic increment agar aman dari upload bersamaan.
     *
     * Admin tetap dicatat penggunaan storage-nya,
     * tetapi tidak dibatasi oleh kuota.
     */
    public function reserve(User $user, int $additionalBytes): void
    {
        if ($additionalBytes <= 0) {
            return;
        }

        $limitBytes = $this->limitBytes();

        $updated = User::query()
            ->whereKey($user->id)
            ->where(function ($query) use ($additionalBytes, $limitBytes) {
                $query
                    ->where('role', 'admin')
                    ->orWhereRaw(
                        'storage_used_bytes + ? <= ?',
                        [$additionalBytes, $limitBytes]
                    );
            })
            ->increment('storage_used_bytes', $additionalBytes);

        if ($updated === 0) {
            throw ValidationException::withMessages([
                'storage' => sprintf(
                    'Storage limit exceeded. Your available storage is %s.',
                    $this->formatBytes(
                        max(0, $limitBytes - $this->usedBytes($user))
                    )
                ),
            ]);
        }

        $this->invalidateAfterCommit($user);
    }

    /**
     * Mengembalikan kapasitas storage.
     *
     * Digunakan ketika:
     * - File dihapus.
     * - Upload gagal setelah reservasi.
     * - Copy gagal setelah reservasi.
     * - Ukuran file berkurang setelah diedit.
     */
    public function release(User $user, int $bytes): void
    {
        if ($bytes <= 0) {
            return;
        }

        User::query()
            ->whereKey($user->id)
            ->update([
                'storage_used_bytes' => DB::raw(
                    'GREATEST(storage_used_bytes - '.(int) $bytes.', 0)'
                ),
            ]);

        $this->invalidateAfterCommit($user);
    }

    /**
     * Menghapus cache setelah transaksi database berhasil.
     *
     * Jika tidak ada transaksi aktif, callback akan
     * dijalankan oleh mekanisme afterCommit Laravel.
     */
    private function invalidateAfterCommit(User $user): void
    {
        DB::afterCommit(function () use ($user) {
            $this->forgetUsageCache($user);
        });
    }

    /**
     * Menghapus cache penggunaan storage.
     */
    private function forgetUsageCache(User $user): void
    {
        $this->cacheStore()->forget(
            $this->cacheKey($user)
        );
    }

    /**
     * Kompatibilitas dengan pemanggilan invalidate() sebelumnya.
     *
     * Jika user tidak diberikan, gunakan user yang sedang login.
     */
    public function invalidate(?User $user = null): void
    {
        $user ??= auth()->user();

        if (! $user) {
            return;
        }

        $this->forgetUsageCache($user);
    }

    /**
     * Memformat bytes menjadi ukuran yang mudah dibaca.
     */
    public function formatBytes(
        int|float $bytes,
        int $precision = 2
    ): string {
        $bytes = max(0, (float) $bytes);

        if ($bytes < 1024) {
            return number_format($bytes, 0).' B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $factor = (int) floor(log($bytes, 1024));

        $factor = min($factor, count($units) - 1);

        return number_format(
            $bytes / (1024 ** $factor),
            $precision
        ).' '.$units[$factor];
    }
}
