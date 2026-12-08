@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" wire:loading.class="opacity-50 pointer-events-none"
        class="flex flex-wrap items-center justify-center gap-1 sm:gap-1.5">
        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span
                class="inline-flex size-8 sm:size-9 shrink-0 items-center justify-center
                       rounded-lg border border-default bg-neutral-primary-soft
                       text-body opacity-50 cursor-not-allowed">
                <x-lucide-chevron-left class="size-4" />
            </span>
        @else
            <button type="button" wire:click="previousPage" wire:loading.attr="disabled" aria-label="Previous page"
                class="inline-flex size-8 sm:size-9 shrink-0 items-center justify-center
                       rounded-lg border border-default bg-neutral-primary-soft
                       text-body hover:bg-neutral-secondary-medium transition cursor-pointer">
                <x-lucide-chevron-left class="size-4" />
            </button>
        @endif

        {{-- Page Numbers --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="hidden sm:inline-flex items-center justify-center px-1.5 text-sm text-body">
                    {{ $element }}
                </span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @php
                        $currentPage = $paginator->currentPage();
                        $lastPage = $paginator->lastPage();

                        // Mobile: tampilkan halaman aktif dan satu halaman di sekitarnya.
                        $showOnMobile = abs($page - $currentPage) <= 1 || $page === 1 || $page === $lastPage;
                    @endphp

                    <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                        @if ($page == $currentPage) aria-current="page" @endif
                        class="
                            {{ $page == $currentPage
                                ? 'bg-brand border-brand text-white font-semibold'
                                : 'bg-neutral-primary-soft border-default text-body hover:bg-neutral-secondary-medium' }}
                            {{ $showOnMobile ? 'inline-flex' : 'hidden sm:inline-flex' }}
                            min-w-8 h-8 sm:min-w-9 sm:h-9 shrink-0 items-center justify-center
                            rounded-lg border px-2 text-xs sm:text-sm transition cursor-pointer
                        ">
                        {{ $page }}
                    </button>
                @endforeach
            @endif
        @endforeach

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage" wire:loading.attr="disabled" aria-label="Next page"
                class="inline-flex size-8 sm:size-9 shrink-0 items-center justify-center
                       rounded-lg border border-default bg-neutral-primary-soft
                       text-body hover:bg-neutral-secondary-medium transition cursor-pointer">
                <x-lucide-chevron-right class="size-4" />
            </button>
        @else
            <span
                class="inline-flex size-8 sm:size-9 shrink-0 items-center justify-center
                       rounded-lg border border-default bg-neutral-primary-soft
                       text-body opacity-50 cursor-not-allowed">
                <x-lucide-chevron-right class="size-4" />
            </span>
        @endif
    </nav>
@endif
