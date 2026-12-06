<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;

new class extends Component {
    /**
     * ID pengguna yang sedang login.
     */
    public int $userId;

    public function mount(): void
    {
        $this->userId = (int) Auth::id();
    }

    /**
     * Jumlah notifikasi belum dibaca.
     */
    #[Computed]
    public function unreadCount(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    /**
     * Lima notifikasi terbaru.
     */
    #[Computed]
    public function notifications()
    {
        return Auth::user()->notifications()->latest()->limit(5)->get();
    }

    /**
     * Event dari Laravel Reverb.
     *
     * Channel: users.{userId}
     * Event: notification.created
     */
    // #[On('echo-private:users.{userId},.notification.created')]
    // public function handleIncomingNotification(): void
    // {
    //     $this->refreshNotificationData();
    // }
    #[On('echo-private:users.{userId},.notification.created')]
    public function handleIncomingNotification(array $event): void
    {
        $user = Auth::user();

        // Ambil ID notifikasi dari payload Reverb.
        $notificationId = $event['notificationId'] ?? null;

        if (!$notificationId) {
            $this->refreshNotificationData();

            return;
        }

        // Pastikan notifikasi memang milik pengguna yang sedang login.
        $notification = $user->notifications()->whereKey($notificationId)->first();

        $this->refreshNotificationData();

        if (!$notification) {
            return;
        }

        $data = $notification->data;

        // Putar suara notifikasi.
        $this->dispatch('play-notification-sound');

        // Susun konten toast.
        $title = $data['title'] ?? 'Notifikasi baru';
        $message = $data['message'] ?? 'Anda menerima notifikasi baru.';

        // Tambahkan preview komentar jika tersedia.
        $preview = trim($data['comment_preview'] ?? '');

        if ($preview !== '') {
            $message .= ' "' . \Illuminate\Support\Str::limit($preview, 120) . '"';
        }

        // Tampilkan toast.
        $this->dispatch('toast', variant: 'info', title: $title, message: $message);
    }

    /**
     * Event lokal ketika notifikasi diperbarui.
     */
    #[On('notification-updated')]
    public function handleNotificationUpdated(): void
    {
        $this->refreshNotificationData();
    }

    /**
     * Bersihkan computed properties dan
     * perbarui badge pada sidebar.
     */
    private function refreshNotificationData(): void
    {
        unset($this->unreadCount, $this->notifications);

        $this->dispatch('notification-count-refresh');
    }

    /**
     * Membuka notifikasi.
     */
    public function openNotification(string $id): void
    {
        $user = Auth::user();

        $notification = $user->notifications()->whereKey($id)->firstOrFail();

        // Tandai sebagai sudah dibaca.
        if ($notification->read_at === null) {
            $notification->markAsRead();

            app(NotificationService::class)->invalidateUnreadCache($user);
        }

        $url = $notification->data['url'] ?? null;

        $this->refreshNotificationData();

        if (!is_string($url) || trim($url) === '') {
            return;
        }

        $parsedUrl = parse_url($url);

        $isRelativeUrl = !isset($parsedUrl['host']) && str_starts_with($url, '/') && !str_starts_with($url, '//');

        $isSameHost = isset($parsedUrl['host']) && strcasecmp($parsedUrl['host'], request()->getHost()) === 0;

        if ($isRelativeUrl || $isSameHost) {
            $this->redirect($url, navigate: true);
        }
    }

    /**
     * Validasi URL internal untuk mencegah open redirect.
     */
    private function isSafeInternalUrl(mixed $url): bool
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        // URL harus berupa path relatif terhadap domain.
        if (!str_starts_with($url, '/')) {
            return false;
        }

        // Tolak protocol-relative URL dan backslash.
        if (str_starts_with($url, '//') || str_contains($url, '\\')) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts) && isset($parts['path']) && str_starts_with($parts['path'], '/') && !isset($parts['host']) && !isset($parts['scheme']);
    }

    /**
     * Tandai semua notifikasi sebagai sudah dibaca.
     */
    public function markAllAsRead(): void
    {
        $user = Auth::user();

        $user->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        app(NotificationService::class)->invalidateUnreadCache($user);

        $this->refreshNotificationData();
    }

    public function render()
    {
        return $this->view();
    }
};
?>
<div x-data="{ openNotifications: false }" @keydown.escape.window="openNotifications = false" class="relative">
    {{-- Notification button --}}
    <button type="button" @click="openNotifications = !openNotifications" :aria-expanded="openNotifications"
        aria-label="Notifications"
        class="relative text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:ring-4 focus:ring-gray-200 dark:focus:ring-gray-700 rounded-lg text-sm p-2.5">
        <x-lucide-bell class="size-5" />

        {{-- Unread badge --}}
        @if ($this->unreadCount > 0)
            <span
                class="absolute right-1 top-1 flex min-w-4 h-4 items-center justify-center rounded-full bg-danger px-1 text-[9px] font-semibold text-white">
                {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    {{-- Notification dropdown --}}
    <div x-cloak x-show="openNotifications" @click.outside="openNotifications = false"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="absolute right-0 top-full z-50 mt-5
               w-[calc(100vw-2rem)] max-w-sm
               overflow-hidden rounded-xl
               border border-default
               bg-neutral-primary-soft shadow-xl">

        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-default px-4 py-3">
            <div>
                <h6 class="text-sm font-semibold text-heading">
                    Notifications
                </h6>

                <p class="mt-0.5 text-xs text-body">
                    Your latest activity
                </p>
            </div>

            @if ($this->unreadCount > 0)
                <span class="rounded-full bg-brand/10 px-2.5 py-1 text-xs font-medium text-brand">
                    {{ $this->unreadCount }} unread
                </span>
            @endif
        </div>

        {{-- Mark all as read --}}
        @if ($this->unreadCount > 0)
            <div class="flex justify-end border-b border-default px-4 py-2">
                <button type="button" wire:click="markAllAsRead" wire:loading.attr="disabled"
                    wire:target="markAllAsRead"
                    class="text-xs font-medium text-brand hover:underline disabled:opacity-50">
                    Mark all as read
                </button>
            </div>
        @endif

        {{-- Notification list --}}
        <div class="max-h-[380px] overflow-y-auto">


            @forelse ($this->notifications as $notification)
                @php
                    $data = $notification->data;

                    $category = $data['category'] ?? 'system';

                    $icon = match ($category) {
                        'project_like' => 'heart',
                        'project_comment' => 'message-circle',
                        'comment_reply' => 'reply',
                        'admin_announcement' => 'megaphone',
                        default => 'bell',
                    };

                    $iconColor = match ($category) {
                        'project_like' => 'text-danger bg-danger/10',
                        'project_comment' => 'text-brand bg-brand/10',
                        'comment_reply' => 'text-success bg-success/10',
                        'admin_announcement' => 'text-warning bg-warning/10',
                        default => 'text-body bg-neutral-secondary-medium',
                    };
                @endphp

                <div wire:key="notification-{{ $notification->id }}"
                    class="border-b border-default transition-colors
               hover:bg-neutral-secondary-soft
               {{ $notification->read_at === null ? 'bg-brand/[0.035]' : '' }}">
                    <div class="flex items-start gap-3 px-4 py-3">

                        {{-- Category icon --}}
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full {{ $iconColor }}">
                            @if ($icon === 'heart')
                                <x-lucide-heart class="size-5" />
                            @elseif ($icon === 'message-circle')
                                <x-lucide-message-circle class="size-5" />
                            @elseif ($icon === 'reply')
                                <x-lucide-reply class="size-5" />
                            @elseif ($icon === 'megaphone')
                                <x-lucide-megaphone class="size-5" />
                            @else
                                <x-lucide-bell class="size-5" />
                            @endif
                        </div>

                        {{-- Notification content --}}
                        <div class="min-w-0 flex-1">

                            {{-- Clickable title and message --}}
                            <button type="button" wire:click="openNotification('{{ $notification->id }}')"
                                class="block w-full text-left">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm font-semibold text-heading">
                                        {{ $data['title'] ?? 'Notification' }}
                                    </p>

                                    @if ($notification->read_at === null)
                                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand"></span>
                                    @endif
                                </div>

                                {{-- Notification message --}}
                                <p class="mt-1 text-xs leading-relaxed text-body">
                                    {{ $data['message'] ?? '' }}
                                </p>
                            </button>

                            {{-- Comment preview --}}
                            @if (in_array($category, ['project_comment', 'comment_reply']) && !empty($data['comment_preview']))
                                <div class="mt-2 rounded-lg border border-default bg-neutral-secondary-soft px-3 py-2">
                                    <p class="line-clamp-3 break-words text-xs leading-relaxed text-heading">
                                        {{ $data['comment_preview'] }}
                                    </p>
                                </div>
                            @endif

                            {{-- Timestamp and action --}}
                            <div class="mt-2 flex items-center justify-between gap-3">

                                <p class="text-[11px] text-body">
                                    {{ $notification->created_at->diffForHumans() }}
                                </p>

                                @if (!empty($data['url']))
                                    <button type="button" wire:click="openNotification('{{ $notification->id }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="openNotification('{{ $notification->id }}')"
                                        class="cursor-pointer inline-flex shrink-0 items-center justify-center gap-1.5
                                                rounded-lg px-3 py-1.5
                                                text-xs font-semibold
                                                text-white bg-brand
                                                hover:bg-brand/90
                                                focus:outline-none focus:ring-4 focus:ring-brand/20
                                                transition
                                                disabled:opacity-50 disabled:cursor-wait">

                                        <span wire:loading.remove
                                            wire:target="openNotification('{{ $notification->id }}')">
                                            View details
                                        </span>

                                        <span wire:loading wire:target="openNotification('{{ $notification->id }}')">
                                            Opening...
                                        </span>
                                    </button>
                                @endif

                            </div>
                        </div>
                    </div>
                </div>

            @empty

                {{-- Empty state --}}
                <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                    <div class="mb-3 flex size-14 items-center justify-center rounded-full bg-neutral-secondary-medium">
                        <x-lucide-bell-off class="size-6 text-body" />
                    </div>

                    <h6 class="text-sm font-semibold text-heading">
                        No notifications yet
                    </h6>

                    <p class="mt-1 max-w-[220px] text-xs leading-relaxed text-body">
                        When something happens, you'll see your notifications here.
                    </p>
                </div>
            @endforelse

        </div>

        {{-- Footer --}}
        <div class="border-t border-default p-3">
            <a href="{{ route('notifications') }}" wire:navigate @click="openNotifications = false"
                class="flex items-center justify-center gap-2 rounded-lg
                       px-3 py-2 text-sm font-medium text-brand
                       transition-colors hover:bg-brand/5">
                View all notifications
                <x-lucide-arrow-right class="size-4" />
            </a>
        </div>

    </div>
</div>
