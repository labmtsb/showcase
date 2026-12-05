<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use App\Services\ProjectStorageService;

new class extends Component {
    /**
     * Mengambil informasi penggunaan storage user.
     */
    #[Computed]
    public function storageUsage(): array
    {
        return app(ProjectStorageService::class)->usage(Auth::user());
    }

    /**
     * Memperbarui informasi storage setelah ada perubahan.
     */
    #[On('project-storage-updated')]
    public function refreshStorage(): void
    {
        unset($this->storageUsage);
    }
};
?>

<div {{ $attributes }}>

    @island(name: 'storage-usage', lazy: true, always: true)

        {{-- Placeholder --}}
        @placeholder
            <div class="space-y-3 animate-pulse mt-4 mb-4">
                <div class="flex items-center justify-between">
                    <div class="h-4 w-24 rounded bg-neutral-200 dark:bg-neutral-700"></div>
                    <div class="h-4 w-10 rounded bg-neutral-200 dark:bg-neutral-700"></div>
                </div>

                <div class="h-2.5 w-full rounded-full bg-neutral-200 dark:bg-neutral-700"></div>

                <div class="flex justify-between">
                    <div class="h-3 w-16 rounded bg-neutral-200 dark:bg-neutral-700"></div>
                    <div class="h-3 w-20 rounded bg-neutral-200 dark:bg-neutral-700"></div>
                </div>
            </div>
        @endplaceholder

        @php
            $storage = $this->storageUsage;
        @endphp

        <div class="p-4 mb-4 mt-4 text-sm text-fg-brand-strong
                   rounded-base bg-brand-softer
                   border border-brand-subtle"
            role="status" aria-label="Storage usage information">

            {{-- Header --}}
            <div class="flex items-center justify-between mb-3">

                <div class="flex items-center gap-2 min-w-0">
                    <x-lucide-hard-drive class="size-5 shrink-0" />

                    <h3 class="font-medium truncate">
                        {{ Auth::user()->name }}
                    </h3>
                </div>

                @if ($storage['is_unlimited'])
                    <span
                        class="inline-flex items-center gap-1
                               text-xs font-medium text-green-700
                               dark:text-green-400">
                        <x-lucide-infinity class="size-4" />
                        Unlimited
                    </span>
                @else
                    <span class="text-xs font-medium tabular-nums">
                        {{ $storage['percentage'] }}%
                    </span>
                @endif

            </div>

            {{-- Admin: Unlimited Storage --}}
            @if ($storage['is_unlimited'])
                <div class="flex items-center gap-2 text-xs">
                    <x-lucide-check-circle class="size-4 shrink-0 text-green-600" />

                    <span>
                        Anda memiliki akses penyimpanan tanpa batas.
                    </span>
                </div>

                {{-- Member: Limited Storage --}}
            @else
                {{-- Storage Label --}}
                <div class="mb-2 text-xs text-heading">
                    Storage usage
                </div>

                {{-- Progress Bar --}}
                <div class="w-full bg-neutral-quaternary
                           rounded-full h-2.5 overflow-hidden"
                    role="progressbar" aria-label="Storage usage" aria-valuemin="0" aria-valuemax="100"
                    aria-valuenow="{{ $storage['percentage'] }}">
                    <div @class([
                        'h-2.5 rounded-full transition-all duration-500 ease-in-out',
                        'bg-brand' => $storage['percentage'] < 80,
                        'bg-yellow-500' =>
                            $storage['percentage'] >= 80 && $storage['percentage'] < 95,
                        'bg-red-500' => $storage['percentage'] >= 95,
                    ]) style="width: {{ $storage['percentage'] }}%"></div>
                </div>

                {{-- Storage Information --}}
                <div class="flex items-center justify-between mt-2 gap-2">

                    <span class="text-xs tabular-nums">
                        {{ $storage['used_formatted'] }}
                        /
                        {{ $storage['limit_formatted'] }}
                    </span>

                    <span class="text-xs text-body tabular-nums">
                        {{ $storage['remaining_formatted'] }} remaining
                    </span>

                </div>

                {{-- Warning: Critical --}}
                @if ($storage['percentage'] >= 95)
                    <div
                        class="flex items-start gap-2 mt-3
                               text-xs text-red-700 dark:text-red-400">
                        <x-lucide-alert-triangle class="size-4 shrink-0" />

                        <span>
                            Storage is almost full.
                            Delete some files to free up space.
                        </span>
                    </div>

                    {{-- Warning: Moderate --}}
                @elseif ($storage['percentage'] >= 80)
                    <div
                        class="flex items-start gap-2 mt-3
                               text-xs text-yellow-700 dark:text-yellow-400">
                        <x-lucide-info class="size-4 shrink-0" />

                        <span>
                            Storage usage has reached
                            {{ $storage['percentage'] }}%.
                        </span>
                    </div>
                @endif
            @endif

        </div>

    @endisland

</div>
