@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" wire:loading.class="opacity-50 pointer-events-none"
        class="flex items-center gap-1">

        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span
                class="inline-flex items-center justify-center w-9 h-9 text-body bg-neutral-primary-soft border border-default rounded-lg opacity-50 cursor-not-allowed">
                <x-lucide-chevron-left class="w-4 h-4" />
            </span>
        @else
            <button type="button" wire:click="previousPage" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center w-9 h-9 text-body bg-neutral-primary-soft border border-default rounded-lg hover:bg-neutral-secondary-medium transition cursor-pointer">
                <x-lucide-chevron-left class="w-4 h-4" />
            </button>
        @endif

        {{-- Page Numbers --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-body">
                    {{ $element }}
                </span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page"
                            class="inline-flex items-center justify-center min-w-9 h-9 px-2 text-sm font-medium text-white bg-brand border border-brand rounded-lg">
                            {{ $page }}
                        </span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                            class="cursor-pointer inline-flex items-center justify-center min-w-9 h-9 px-2 text-sm text-body bg-neutral-primary-soft border border-default rounded-lg hover:bg-neutral-secondary-medium transition">
                            {{ $page }}
                        </button>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage" wire:loading.attr="disabled"
                class="inline-flex items-center justify-center w-9 h-9 text-body bg-neutral-primary-soft border border-default rounded-lg hover:bg-neutral-secondary-medium transition cursor-pointer">
                <x-lucide-chevron-right class="w-4 h-4" />
            </button>
        @else
            <span
                class="inline-flex items-center justify-center w-9 h-9 text-body bg-neutral-primary-soft border border-default rounded-lg opacity-50 cursor-not-allowed">
                <x-lucide-chevron-right class="w-4 h-4" />
            </span>
        @endif

    </nav>
@endif
