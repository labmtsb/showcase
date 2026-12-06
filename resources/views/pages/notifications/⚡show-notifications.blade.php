<?php

use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public string $title = 'Notifications';

    public array $breadcrumb = [['name' => 'Notifications', 'url' => '#']];

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }

    #[Url]
    public string $filter = 'all';

    public ?string $notificationToDelete = null;

    /**
     * Jumlah seluruh notifikasi.
     */
    #[Computed]
    public function totalCount(): int
    {
        return Auth::user()->notifications()->count();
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
     * Jumlah notifikasi yang sudah dibaca.
     */
    #[Computed]
    public function readCount(): int
    {
        return Auth::user()->readNotifications()->count();
    }

    /**
     * Daftar notifikasi berdasarkan filter.
     */
    #[Computed]
    public function notifications()
    {
        $query = Auth::user()->notifications();

        if ($this->filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($this->filter === 'read') {
            $query->whereNotNull('read_at');
        }

        return $query->latest()->limit(10)->get();
    }

    /**
     * Mengubah filter notifikasi.
     */
    public function setFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'unread', 'read'], true), 400);

        $this->filter = $filter;

        unset($this->notifications);
    }

    /**
     * Menandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(string $id): void
    {
        $notification = Auth::user()->notifications()->whereKey($id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $this->invalidateNotificationData();

        $this->dispatch('notification-updated');
    }

    /**
     * Menandai semua notifikasi sebagai sudah dibaca.
     */
    public function markAllAsRead(): void
    {
        Auth::user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        $this->invalidateNotificationData();

        $this->dispatch('notification-updated');
    }

    public function confirmDelete(string $id): void
    {
        Auth::user()->notifications()->whereKey($id)->firstOrFail();

        $this->notificationToDelete = $id;

        $this->dispatch('open-modal', name: 'deleteNotificationModal');
    }

    /**
     * Menghapus satu notifikasi.
     */
    public function deleteNotification(): void
    {
        if (!$this->notificationToDelete) {
            return;
        }

        Auth::user()->notifications()->whereKey($this->notificationToDelete)->firstOrFail()->delete();

        $this->notificationToDelete = null;

        $this->invalidateNotificationData();

        // Beri tahu seluruh komponen yang mendengarkan event ini.
        $this->dispatch('notification-updated');

        $this->dispatch('close-modal', name: 'deleteNotificationModal');

        $this->dispatch('toast', variant: 'success', message: 'Notification deleted successfully.');
    }

    /**
     * Membuka notifikasi.
     */
    public function openNotification(string $id): void
    {
        $notification = Auth::user()->notifications()->whereKey($id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();

            $this->dispatch('notification-updated');
        }

        $this->invalidateNotificationData();

        $url = $notification->data['url'] ?? null;

        if (!$url || !is_string($url)) {
            return;
        }

        $parsedUrl = parse_url($url);

        if (!$parsedUrl) {
            return;
        }

        // URL relatif internal.
        $isRelative = !isset($parsedUrl['scheme']) && !isset($parsedUrl['host']) && isset($parsedUrl['path']) && str_starts_with($parsedUrl['path'], '/') && !str_starts_with($parsedUrl['path'], '//');

        // URL absolut dengan host yang sama.
        $isSameHost = isset($parsedUrl['host']) && strtolower($parsedUrl['host']) === strtolower(request()->getHost()) && in_array($parsedUrl['scheme'] ?? '', ['http', 'https'], true);

        if ($isRelative || $isSameHost) {
            $this->redirect($url, navigate: true);
        }
    }

    /**
     * Membersihkan computed properties.
     */
    private function invalidateNotificationData(): void
    {
        unset($this->totalCount, $this->unreadCount, $this->readCount, $this->notifications);
    }
};
?>

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-semibold text-heading">
                    Notifications
                </h1>

                @if ($this->unreadCount > 0)
                    <span
                        class="inline-flex items-center rounded-full bg-brand/10 px-2.5 py-1 text-xs font-medium text-brand">
                        {{ $this->unreadCount }} unread
                    </span>
                @endif
            </div>

            <p class="mt-1 text-sm text-body">
                Stay updated with your latest activities and announcements.
            </p>
        </div>

        @if ($this->unreadCount > 0)
            <button type="button" wire:click="markAllAsRead" wire:loading.attr="disabled" wire:target="markAllAsRead"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-default bg-neutral-primary-soft px-3 py-2 text-sm font-medium text-heading transition hover:bg-neutral-secondary-soft disabled:opacity-50">
                <x-lucide-check-check class="size-4" />

                <span wire:loading.remove wire:target="markAllAsRead">
                    Mark all as read
                </span>

                <span wire:loading wire:target="markAllAsRead">
                    Processing...
                </span>
            </button>
        @endif

    </div>

    {{-- Statistics --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

        <div class="rounded-xl border border-default bg-neutral-primary-soft p-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-body">
                    All notifications
                </span>

                <x-lucide-bell class="size-5 text-body" />
            </div>

            <p class="mt-3 text-2xl font-semibold tabular-nums text-heading">
                {{ $this->totalCount }}
            </p>
        </div>

        <div class="rounded-xl border border-default bg-neutral-primary-soft p-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-body">
                    Unread
                </span>

                <x-lucide-bell-dot class="size-5 text-brand" />
            </div>

            <p class="mt-3 text-2xl font-semibold tabular-nums text-heading">
                {{ $this->unreadCount }}
            </p>
        </div>

        <div class="rounded-xl border border-default bg-neutral-primary-soft p-4">
            <div class="flex items-center justify-between">
                <span class="text-sm text-body">
                    Read
                </span>

                <x-lucide-check-circle class="size-5 text-body" />
            </div>

            <p class="mt-3 text-2xl font-semibold tabular-nums text-heading">
                {{ $this->readCount }}
            </p>
        </div>

    </div>

    {{-- Notification list --}}
    <div class="overflow-hidden rounded-xl border border-default bg-neutral-primary-soft">

        {{-- Filter header --}}
        <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="font-semibold text-heading">
                    Recent activity
                </h2>

                <p class="mt-1 text-xs text-body">
                    Your latest notifications.
                </p>
            </div>

            <div class="flex items-center gap-1 rounded-lg bg-neutral-secondary-soft p-1">

                <button type="button" wire:click="setFilter('all')"
                    class="{{ $filter === 'all' ? 'bg-neutral-primary-soft text-heading shadow-sm' : 'text-body hover:text-heading' }} rounded-md px-3 py-1.5 text-xs font-medium transition">
                    All
                    <span class="ml-1 tabular-nums">
                        {{ $this->totalCount }}
                    </span>
                </button>

                <button type="button" wire:click="setFilter('unread')"
                    class="{{ $filter === 'unread' ? 'bg-neutral-primary-soft text-heading shadow-sm' : 'text-body hover:text-heading' }} rounded-md px-3 py-1.5 text-xs font-medium transition">
                    Unread
                    <span class="ml-1 tabular-nums">
                        {{ $this->unreadCount }}
                    </span>
                </button>

                <button type="button" wire:click="setFilter('read')"
                    class="{{ $filter === 'read' ? 'bg-neutral-primary-soft text-heading shadow-sm' : 'text-body hover:text-heading' }} rounded-md px-3 py-1.5 text-xs font-medium transition">
                    Read
                    <span class="ml-1 tabular-nums">
                        {{ $this->readCount }}
                    </span>
                </button>

            </div>

        </div>

        {{-- List --}}
        <div wire:loading.class="opacity-50" wire:target="setFilter, markAllAsRead, markAsRead, deleteNotification"
            class="divide-y divide-default transition-opacity">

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

                    $iconStyle = match ($category) {
                        'project_like' => 'bg-pink-500/10 text-pink-500',
                        'project_comment', 'comment_reply' => 'bg-blue-500/10 text-blue-500',
                        'admin_announcement' => 'bg-amber-500/10 text-amber-500',
                        default => 'bg-neutral-secondary-soft text-body',
                    };

                    $isUnread = $notification->read_at === null;
                @endphp

                <div wire:key="notification-{{ $notification->id }}"
                    class="{{ $isUnread ? 'bg-brand/[0.025]' : '' }} group flex gap-3 p-4 transition hover:bg-neutral-secondary-soft/60 sm:p-5">

                    {{-- Icon --}}
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $iconStyle }}">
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

                    {{-- Content --}}
                    <div class="min-w-0 flex-1">

                        <div class="flex flex-wrap items-center gap-2">

                            <h3 class="text-sm font-semibold text-heading">
                                {{ $data['title'] ?? 'Notification' }}
                            </h3>

                            @if ($isUnread)
                                <span class="size-2 rounded-full bg-brand"></span>
                                <span class="text-[11px] font-medium text-brand">
                                    Unread
                                </span>
                            @endif

                        </div>

                        <p class="mt-1 text-sm leading-relaxed text-body">
                            {{ $data['message'] ?? '' }}
                        </p>

                        {{-- Comment preview --}}
                        @if (in_array($category, ['project_comment', 'comment_reply'], true) && !empty($data['comment_preview']))
                            <div class="mt-3 rounded-lg border border-default bg-neutral-secondary-soft px-3 py-2.5">
                                <p class="line-clamp-3 break-words text-sm leading-relaxed text-heading">
                                    {{ $data['comment_preview'] }}
                                </p>
                            </div>
                        @endif

                        {{-- Project name --}}
                        @if (!empty($data['project_name']))
                            <p class="mt-2 flex items-center gap-1.5 text-xs text-body">
                                <x-lucide-folder class="size-3.5" />
                                {{ $data['project_name'] }}
                            </p>
                        @endif

                        {{-- Actor --}}
                        @if (!empty($data['actor']['name']))
                            <p class="mt-2 text-xs text-body">
                                By
                                <span class="font-medium text-heading">
                                    {{ $data['actor']['name'] }}
                                </span>
                            </p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-3">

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

                                    View details
                                </button>
                            @elseif ($isUnread)
                                <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                    class="text-xs font-semibold text-brand hover:underline">
                                    Mark as read
                                </button>
                            @endif

                            <span class="text-xs text-body">
                                {{ $notification->created_at->diffForHumans() }}
                            </span>

                        </div>

                    </div>

                    {{-- Actions --}}
                    <div class="flex shrink-0 items-start gap-1">

                        @if ($isUnread)
                            <button type="button" wire:click="markAsRead('{{ $notification->id }}')"
                                wire:loading.attr="disabled" wire:target="markAsRead('{{ $notification->id }}')"
                                title="Mark as read"
                                class="rounded-lg p-2 text-body transition hover:bg-neutral-secondary-soft hover:text-heading">
                                <x-lucide-check class="size-4" />
                            </button>
                        @endif

                        <button type="button" wire:click="confirmDelete('{{ $notification->id }}')"
                            wire:loading.attr="disabled" wire:target="confirmDelete" title="Delete notification"
                            class="rounded-lg p-2 text-body transition hover:bg-danger/10 hover:text-danger">
                            <x-lucide-trash-2 class="size-4" />
                        </button>

                    </div>

                </div>

            @empty

                {{-- Empty state --}}
                <div class="flex flex-col items-center justify-center px-4 py-16 text-center">

                    <div class="flex size-16 items-center justify-center rounded-2xl bg-neutral-secondary-soft">
                        @if ($filter === 'unread')
                            <x-lucide-check-check class="size-7 text-body" />
                        @else
                            <x-lucide-bell-off class="size-7 text-body" />
                        @endif
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-heading">
                        @if ($filter === 'unread')
                            You're all caught up!
                        @elseif ($filter === 'read')
                            No read notifications
                        @else
                            No notifications yet
                        @endif
                    </h3>

                    <p class="mt-1 max-w-sm text-sm text-body">
                        @if ($filter === 'unread')
                            You don't have any unread notifications at the moment.
                        @elseif ($filter === 'read')
                            Notifications you've read will appear here.
                        @else
                            When something happens in your projects, you'll see it here.
                        @endif
                    </p>

                </div>
            @endforelse

        </div>

        {{-- Footer --}}
        @if ($this->totalCount > 0)
            <div class="border-t border-default px-4 py-3">
                <p class="text-center text-xs text-body">
                    Showing {{ $this->notifications->count() }} of {{ $this->totalCount }} notifications
                </p>
            </div>
        @endif

    </div>

    <x-modal name="deleteNotificationModal" title="Delete notification?"
        description="Are you sure you want to delete this notification?" size="sm">
        <div class="space-y-4">

            <div class="flex items-start gap-3 rounded-lg border border-danger/20 bg-danger/5 p-4">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-danger/10 text-danger">
                    <x-lucide-triangle-alert class="size-5" />
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-heading">
                        This action cannot be undone.
                    </h3>

                    <p class="mt-1 text-sm text-body">
                        The selected notification will be permanently deleted.
                    </p>
                </div>
            </div>

            <x-form livewire action="deleteNotification">
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="secondary"
                        x-on:click="$dispatch('close-modal', { name: 'deleteNotificationModal' })" label="">
                        Cancel
                    </x-button>

                    <x-button type="submit" variant="danger" wire:loading.attr="disabled"
                        wire:target="deleteNotification" label="">
                        <span wire:loading.remove wire:target="deleteNotification">
                            Delete notification
                        </span>

                        <span wire:loading wire:target="deleteNotification">
                            Deleting...
                        </span>
                    </x-button>
                </div>
            </x-form>

        </div>
    </x-modal>

</div>
