@props([
    'title' => 'Statistics',
    'value' => '0',
    'description' => null,

    // Appearance
    'variant' => 'brand',
    'size' => 'default',

    // Trend
    'trend' => null,
    'trendDirection' => 'up',
    'trendLabel' => null,

    // Behavior
    'loading' => false,
    'href' => null,
])

@php
    $variants = [
        'brand' => [
            'icon' => 'bg-brand/10 text-brand',
            'trend' => 'text-brand bg-brand/10',
        ],
        'success' => [
            'icon' => 'bg-green-500/10 text-green-600 dark:text-green-400',
            'trend' => 'text-green-700 bg-green-500/10 dark:text-green-400',
        ],
        'warning' => [
            'icon' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
            'trend' => 'text-amber-700 bg-amber-500/10 dark:text-amber-400',
        ],
        'danger' => [
            'icon' => 'bg-red-500/10 text-red-600 dark:text-red-400',
            'trend' => 'text-red-700 bg-red-500/10 dark:text-red-400',
        ],
        'info' => [
            'icon' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
            'trend' => 'text-blue-700 bg-blue-500/10 dark:text-blue-400',
        ],
        'neutral' => [
            'icon' => 'bg-neutral-secondary-medium text-body',
            'trend' => 'text-body bg-neutral-secondary-medium',
        ],
    ];

    $theme = $variants[$variant] ?? $variants['brand'];

    $padding = match ($size) {
        'sm' => 'p-4',
        'lg' => 'p-7',
        default => 'p-5',
    };

    $trendClass = match ($trendDirection) {
        'down' => 'text-red-600 bg-red-500/10 dark:text-red-400',
        'neutral' => 'text-body bg-neutral-secondary-medium',
        default => $theme['trend'],
    };
@endphp

@if ($href)
    <a href="{{ $href }}" wire:navigate
        {{ $attributes->class([
            'block bg-neutral-primary-soft border border-default rounded-base shadow-xs transition-all duration-200',
            'hover:border-brand hover:shadow-md' => !$loading,
            $padding,
        ]) }}>
    @else
        <div
            {{ $attributes->class(['bg-neutral-primary-soft border border-default rounded-base shadow-xs', $padding]) }}>
@endif

@if ($loading)

    {{-- Loading Skeleton --}}
    <div class="animate-pulse">

        <div class="flex justify-between items-center mb-5">
            <div class="h-4 w-28 bg-neutral-secondary-medium rounded"></div>
            <div class="w-10 h-10 bg-neutral-secondary-medium rounded-base"></div>
        </div>

        <div class="h-8 w-20 bg-neutral-secondary-medium rounded mb-3"></div>

        <div class="h-3 w-36 bg-neutral-secondary-medium rounded"></div>

    </div>
@else
    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 mb-4">

        <h3 class="text-sm font-medium text-body">
            {{ $title }}
        </h3>

        @if (isset($icon))
            <div class="flex items-center justify-center w-10 h-10 rounded-base shrink-0 {{ $theme['icon'] }}">
                {{ $icon }}
            </div>
        @endif

    </div>

    {{-- Value --}}
    <div class="flex items-baseline gap-2 flex-wrap">

        <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-heading tabular-nums">
            {{ $value }}
        </h2>

        @if ($trend !== null)
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium {{ $trendClass }}">

                @if ($trendDirection === 'down')
                    <x-lucide-trending-down class="w-3.5 h-3.5" />
                @elseif ($trendDirection === 'neutral')
                    <x-lucide-minus class="w-3.5 h-3.5" />
                @else
                    <x-lucide-trending-up class="w-3.5 h-3.5" />
                @endif

                {{ $trend }}

            </span>
        @endif

    </div>

    {{-- Description --}}
    @if ($description)
        <p class="text-xs text-body mt-2">
            {{ $description }}
        </p>
    @endif

    {{-- Footer Slot --}}
    @if (isset($footer))
        <div class="mt-4 pt-3 border-t border-default">
            {{ $footer }}
        </div>
    @endif

@endif

@if ($href)
    </a>
@else
    </div>
@endif
