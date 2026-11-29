@props([
    // Data
    'data' => collect(),

    // Appearance
    'title' => 'Recent Projects',
    'description' => 'Your recently updated projects',
    'limit' => 5,

    // Loading
    'loading' => false,
    'skeleton' => 3,

    // Empty state
    'emptyTitle' => 'No projects yet',
    'emptyDescription' => 'Start creating your first project.',

    // Navigation
    'viewAllUrl' => null,
    'viewAllLabel' => 'View all projects',

    // Options
    'showSlug' => true,
    'showDate' => true,
    'showLikes' => true,
    'showComments' => true,
    'showStatus' => true,
])

@php
    $projects = $data?->take($limit) ?? collect();

    $statusStyles = [
        'published' => 'text-green-700 bg-green-500/10 dark:text-green-400',
        'draft' => 'text-gray-600 bg-gray-500/10 dark:text-gray-400',
        'pending' => 'text-amber-700 bg-amber-500/10 dark:text-amber-400',
        'archived' => 'text-red-700 bg-red-500/10 dark:text-red-400',
    ];
@endphp

<div {{ $attributes->class(['bg-neutral-primary-soft border border-default rounded-base shadow-xs overflow-hidden']) }}>

    {{-- Header --}}
    <div class="flex items-center justify-between gap-3 p-5">

        <div>
            <h3 class="text-base font-semibold text-heading">
                {{ $title }}
            </h3>

            @if ($description)
                <p class="text-xs text-body mt-1">
                    {{ $description }}
                </p>
            @endif
        </div>

        @if (isset($headerAction))
            <div class="shrink-0">
                {{ $headerAction }}
            </div>
        @endif

    </div>

    <div class="border-t border-default">

        {{-- Loading Skeleton --}}
        @if ($loading)

            @for ($i = 0; $i < $skeleton; $i++)
                <div class="flex items-center gap-3 p-4 border-b border-default animate-pulse">

                    <div class="w-11 h-11 rounded-base bg-neutral-secondary-medium shrink-0"></div>

                    <div class="flex-1 min-w-0 space-y-2">
                        <div class="h-4 w-36 bg-neutral-secondary-medium rounded"></div>
                        <div class="h-3 w-24 bg-neutral-secondary-medium rounded"></div>
                        <div class="h-3 w-20 bg-neutral-secondary-medium rounded"></div>
                    </div>

                    <div class="w-7 h-7 rounded-base bg-neutral-secondary-medium"></div>

                </div>
            @endfor

            {{-- Empty State --}}
        @elseif ($projects->isEmpty())
            <div class="flex flex-col items-center justify-center text-center px-5 py-12">

                <div class="flex items-center justify-center w-12 h-12 rounded-full bg-neutral-secondary-medium mb-3">
                    <x-lucide-folder-open class="w-6 h-6 text-body" />
                </div>

                <h4 class="text-sm font-semibold text-heading mb-1">
                    {{ $emptyTitle }}
                </h4>

                <p class="text-xs text-body mb-4 max-w-xs">
                    {{ $emptyDescription }}
                </p>

                @if (isset($emptyAction))
                    {{ $emptyAction }}
                @endif

            </div>

            {{-- Project List --}}
        @else
            @foreach ($projects as $project)
                @php
                    $status = strtolower(data_get($project, 'status', ''));
                    $statusClass = $statusStyles[$status] ?? 'text-body bg-neutral-secondary-medium';
                @endphp

                <div wire:key="recent-project-{{ data_get($project, 'id', $loop->index) }}"
                    class="flex items-center gap-3 p-4 border-b border-default last:border-b-0 hover:bg-neutral-secondary-soft transition-colors">

                    {{-- Project Icon --}}
                    <div
                        class="flex items-center justify-center w-11 h-11 rounded-base bg-brand/10 text-brand shrink-0">
                        <x-lucide-file-code-2 class="w-5 h-5" />
                    </div>

                    {{-- Project Information --}}
                    <div class="flex-1 min-w-0">

                        <h4 class="text-sm font-semibold text-heading truncate">
                            {{ data_get($project, 'project_name', 'Untitled Project') }}
                        </h4>

                        @if ($showSlug)
                            <p class="text-xs text-body truncate mt-0.5">
                                {{ data_get($project, 'slug', '-') }}
                            </p>
                        @endif

                        <div class="flex items-center flex-wrap gap-x-3 gap-y-1 mt-2">

                            {{-- Status --}}
                            @if ($showStatus && data_get($project, 'status'))
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $statusClass }}">
                                    {{ ucfirst($status) }}
                                </span>
                            @endif

                            {{-- Grade --}}
                            @if (data_get($project, 'grade') !== null)
                                <span class="text-xs text-body">
                                    Grade: {{ data_get($project, 'grade') }}
                                </span>
                            @endif

                            {{-- Likes --}}
                            @if ($showLikes)
                                <span class="inline-flex items-center gap-1 text-xs text-body">
                                    <x-lucide-heart class="w-3.5 h-3.5" />
                                    {{ number_format(data_get($project, 'likes', 0)) }}
                                </span>
                            @endif

                            {{-- Comments --}}
                            @if ($showComments)
                                <span class="inline-flex items-center gap-1 text-xs text-body">
                                    <x-lucide-message-circle class="w-3.5 h-3.5" />
                                    {{ number_format(data_get($project, 'comments', 0)) }}
                                </span>
                            @endif

                        </div>

                        {{-- Updated Date --}}
                        @if ($showDate && data_get($project, 'updated_at'))
                            <p class="text-xs text-body mt-2">
                                <x-lucide-clock class="w-3 h-3 inline mr-1" />
                                Updated {{ data_get($project, 'updated_at')->diffForHumans() }}
                            </p>
                        @endif

                    </div>

                    {{-- Custom Actions --}}
                    @if (isset($rowActions))
                        <div class="shrink-0">
                            {!! $rowActions($project)->render() !!}
                        </div>
                    @endif

                </div>
            @endforeach

        @endif

    </div>

    {{-- Footer --}}
    @if ($viewAllUrl || isset($footer))
        <div class="p-4 border-t border-default">

            @if (isset($footer))
                {{ $footer }}
            @elseif ($viewAllUrl)
                <a href="{{ $viewAllUrl }}" wire:navigate.hover
                    class="flex items-center justify-center gap-2 text-sm font-medium text-brand hover:text-brand-strong transition-colors">
                    {{ $viewAllLabel }}
                    <x-lucide-arrow-right class="w-4 h-4" />
                </a>
            @endif

        </div>
    @endif

</div>
