<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationService
{
    private const MAX_NOTIFICATIONS = 10;

    public function send(
        User $recipient,
        User $actor,
        string $category,
        string $title,
        string $message,
        ?string $url = null,
        array $extra = [],
    ): DatabaseNotification {

        return DB::transaction(function () use (
            $recipient,
            $actor,
            $category,
            $title,
            $message,
            $url,
            $extra
        ) {

            // Lock user untuk mencegah race condition.
            $user = User::query()
                ->whereKey($recipient->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Simpan notifikasi baru.
            $notification = $user->notifications()->create([
                'id' => (string) Str::orderedUuid(),
                'type' => 'AppNotification',

                'data' => array_merge([
                    'category' => $category,
                    'title' => $title,
                    'message' => $message,
                    'url' => $url,

                    'actor' => [
                        'id' => $actor->id,
                        'name' => $actor->name,
                        'avatar' => $actor->avatar,
                    ],
                ], $extra),
            ]);

            // Broadcast setelah transaksi database berhasil commit.
            DB::afterCommit(function () use ($recipient, $notification) {
                event(new NotificationCreated(
                    userId: (int) $recipient->id,
                    notificationId: (string) $notification->id,
                ));
            });

            // Ambil notifikasi di luar 10 terbaru.
            $oldNotificationIds = $user->notifications()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->skip(self::MAX_NOTIFICATIONS)
                ->take(1000000)
                ->pluck('id');

            // Hapus notifikasi lama.
            if ($oldNotificationIds->isNotEmpty()) {
                $user->notifications()
                    ->whereIn('id', $oldNotificationIds)
                    ->delete();
            }

            $this->invalidateUnreadCache($recipient);

            return $notification;
        });
    }

    private function unreadCacheKey(User $user): string
    {
        return "notifications:user:{$user->id}:unread-count";
    }

    public function unreadCount(User $user): int
    {
        return (int) Cache::store('redis')->remember(
            $this->unreadCacheKey($user),
            now()->addMinutes(10),
            fn () => $user->unreadNotifications()->count()
        );
    }

    public function invalidateUnreadCache(User $user): void
    {
        Cache::store('redis')->forget(
            $this->unreadCacheKey($user)
        );
    }
}
