<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $route;
    public $label;
    public $icon = 'house';

    // Properti opsional
    public bool $showBadge = false;
    public string $badgeType = 'unread';

    #[Computed]
    public function badgeCount(): int
    {
        if (!$this->showBadge || !Auth::check()) {
            return 0;
        }

        return match ($this->badgeType) {
            'notifications' => Auth::user()->notifications()->count(),
            'unread' => Auth::user()->unreadNotifications()->count(),
            default => 0,
        };
    }

    #[On('notification-count-refresh')]
    public function refreshBadge(): void
    {
        unset($this->badgeCount);
    }
};
?>

<li>
    <a href="{{ $route }}" wire:navigate.hover wire:current="text-fg-brand"
        class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand group"
        @click="$dispatch('toggle-sidebar')">
        <x-dynamic-component :component="'lucide-' . $icon" class="w-5 h-5 transition duration-75 group-hover:text-fg-brand" />

        <span class="ms-3 flex-1">{{ $label }}</span>

        @if ($showBadge && $this->badgeCount > 0)
            <span
                class="inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-danger px-1.5 text-[10px] font-semibold leading-none text-white">
                {{ $this->badgeCount > 99 ? '99+' : $this->badgeCount }}
            </span>
        @endif
    </a>
</li>
