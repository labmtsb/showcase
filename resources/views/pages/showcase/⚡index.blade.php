<?php

use App\Models\Project;
use App\Services\IdEncoder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $title = 'Showcase';

    public array $breadcrumb = [['name' => 'Showcase', 'url' => '#']];

    public function rendering($view): void
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }

    #[Computed]
    public function showcaseProjects(): Collection
    {
        return Project::query()
            ->with(['user:id,name,avatar'])
            ->where('visibility', 'public')
            ->latest()
            ->limit(20)
            ->get()
            ->map(function (Project $project) {
                // Gunakan encoder yang sama dengan route preview.
                $encodedUserId = app(IdEncoder::class)->encode($project->user_id);

                $project->setAttribute(
                    'preview_url',
                    route('project.preview', [
                        'user' => $encodedUserId,
                        'project' => $project->slug,
                    ]),
                );

                return $project;
            });
    }
};
?>

<div x-data="{
    activeIndex: 0,
    infoExpanded: true,
    total: {{ $this->showcaseProjects->count() }},

    previous() {
        if (this.activeIndex <= 0) return;

        this.$refs.track.scrollBy({
            left: -this.$refs.track.clientWidth,
            behavior: 'smooth'
        });
    },

    next() {
        if (this.activeIndex >= this.total - 1) return;

        this.$refs.track.scrollBy({
            left: this.$refs.track.clientWidth,
            behavior: 'smooth'
        });
    },

    goTo(index) {
        this.$refs.track.scrollTo({
            left: index * this.$refs.track.clientWidth,
            behavior: 'smooth'
        });
    }
}" class="relative min-h-screen overflow-hidden bg-gray-950 text-white rounded-lg shadow-lg">

    @php
        $projects = $this->showcaseProjects;
    @endphp

    {{-- Showcase Header --}}
    <header
        class="relative z-30 h-16 px-4 sm:px-6 flex items-center justify-between
           border-b border-default
           bg-neutral-primary-soft/90 backdrop-blur-md">

        <a href="{{ route('showcase') }}" wire:navigate class="flex items-center gap-3">
            <div class="flex items-center justify-center w-9 h-9 bg-brand rounded-lg">
                <x-lucide-layers class="w-5 h-5 text-white" />
            </div>

            <div>
                <h1 class="text-sm font-bold tracking-wider text-heading">
                    SHOWCASE
                </h1>

                <p class="text-[10px] text-body">
                    Explore creative projects
                </p>
            </div>
        </a>

        <div class="flex items-center gap-3">

            {{-- Public Gallery Status --}}
            <span class="hidden sm:inline-flex items-center gap-2 text-xs text-body">
                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                Public Gallery
            </span>

            {{-- Project Count --}}
            <span
                class="px-3 py-1.5 text-xs font-medium rounded-full
                     bg-neutral-tertiary text-heading border border-default">
                {{ $projects->count() }} Projects
            </span>

        </div>
    </header>



    {{-- Main Showcase --}}
    <main class="relative h-[calc(100dvh-4rem)] min-h-[560px] flex flex-col bg-neutral-primary-soft">

        @if ($projects->isEmpty())

            {{-- Empty State --}}
            <div class="flex-1 flex items-center justify-center p-6">
                <div class="max-w-md text-center">

                    <div
                        class="flex items-center justify-center w-20 h-20 mx-auto rounded-2xl bg-white/5 border border-white/10">
                        <x-lucide-folder-open class="w-10 h-10 text-gray-500" />
                    </div>

                    <h2 class="mt-6 text-xl font-semibold text-white">
                        No Public Projects Yet
                    </h2>

                    <p class="mt-2 text-sm text-gray-400">
                        There are currently no public projects available to showcase.
                    </p>

                </div>
            </div>
        @else
            {{-- Project Slider --}}
            <div x-ref="track" id="showcase-track"
                x-on:scroll.debounce.100ms="
                activeIndex = Math.round(
                    $el.scrollLeft / $el.clientWidth
                )
            "
                class="showcase-track flex-1 min-h-0 flex overflow-x-auto overflow-y-hidden snap-x snap-mandatory scroll-smooth bg-neutral-primary-soft">

                @foreach ($projects as $index => $project)
                    <section wire:key="showcase-project-{{ $project->id }}"
                        class="relative flex flex-col shrink-0 w-full h-full snap-start snap-always">

                        {{-- Preview Area --}}
                        <div
                            class="relative flex-1 min-h-0 overflow-hidden bg-neutral-secondary flex items-center justify-center p-4 sm:p-6 bg-neutral-primary-soft">

                            {{-- Device Mockup --}}
                            <div
                                class="relative flex flex-col w-full h-full max-w-7xl
                                    min-h-0 rounded-xl overflow-hidden
                                    bg-neutral-primary-soft
                                    border border-default shadow-2xl">

                                {{-- Browser Toolbar --}}
                                <div
                                    class="shrink-0 h-10 flex items-center gap-3 px-4 bg-neutral-primary-soft border-b border-default">

                                    {{-- Window Controls --}}
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-yellow-500"></span>
                                        <span class="w-2.5 h-2.5 rounded-full bg-green-500"></span>
                                    </div>

                                    {{-- Address Bar --}}
                                    <div class="flex-1 flex justify-center">
                                        <div
                                            class="w-full max-w-lg h-6 px-3 rounded-md
                            flex items-center justify-center gap-2
                            bg-neutral-secondary border border-default
                            text-xs text-body truncate">

                                            <x-lucide-lock class="w-3 h-3 shrink-0" />

                                            <span class="truncate">
                                                {{ $project->project_name }}
                                            </span>
                                        </div>
                                    </div>

                                    <x-lucide-more-horizontal class="w-5 h-5 text-body shrink-0" />
                                </div>

                                {{-- Screen --}}
                                <div class="relative flex-1 min-h-0 bg-white">

                                    <iframe src="{{ $project->preview_url }}"
                                        title="Preview {{ $project->project_name }}"
                                        loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                        sandbox="allow-scripts allow-forms" referrerpolicy="no-referrer"
                                        class="w-full h-full border-0 bg-white"></iframe>

                                    {{-- Previous Button --}}
                                    <button type="button" @click="previous()" x-show="activeIndex > 0"
                                        x-transition.opacity
                                        class="absolute left-4 top-1/2 -translate-y-1/2 z-10
                                            flex items-center justify-center
                                            w-11 h-11 rounded-full
                                            bg-neutral-primary-soft/90
                                            border border-default shadow-lg
                                            text-heading hover:bg-neutral-tertiary
                                            transition"
                                        aria-label="Proyek sebelumnya">
                                        <x-lucide-chevron-left class="w-6 h-6" />
                                    </button>

                                    {{-- Next Button --}}
                                    <button type="button" @click="next()" x-show="activeIndex < total - 1"
                                        x-transition.opacity
                                        class="absolute right-4 top-1/2 -translate-y-1/2 z-10
                                            flex items-center justify-center
                                            w-11 h-11 rounded-full
                                            bg-neutral-primary-soft/90
                                            border border-default shadow-lg
                                            text-heading hover:bg-neutral-tertiary
                                            transition"
                                        aria-label="Proyek berikutnya">
                                        <x-lucide-chevron-right class="w-6 h-6" />
                                    </button>

                                </div>
                            </div>
                        </div>



                        {{-- Project Information Panel --}}
                        <div class="shrink-0 bg-neutral-primary-soft border-t border-default shadow-md">
                            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

                                    {{-- Project Information --}}
                                    <div class="flex items-start gap-3 min-w-0 flex-1">
                                        {{-- User Avatar --}}
                                        <img src="{{ $project->user->avatar ? asset($project->user->avatar) : asset('images/default-avatar.png') }}"
                                            alt="{{ $project->user->name }}"
                                            class="w-11 h-11 rounded-full object-cover border border-default shrink-0">

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <h2 class="text-lg font-semibold text-heading truncate">
                                                    {{ $project->project_name }}
                                                </h2>

                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-success/10 text-success">
                                                    Public
                                                </span>
                                            </div>

                                            <p class="text-sm text-body">
                                                Oleh {{ $project->user->name }}
                                            </p>

                                            @if ($project->description)
                                                <p class="text-sm text-body mt-2 line-clamp-2">
                                                    {{ $project->description }}
                                                </p>
                                            @endif

                                            {{-- Project Metadata --}}
                                            <div
                                                class="flex flex-wrap items-center gap-x-4 gap-y-2 mt-3 text-xs text-body">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-lucide-graduation-cap class="w-4 h-4" />
                                                    {{ $project->grade ?? 'Umum' }}
                                                </span>

                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-lucide-calendar class="w-4 h-4" />
                                                    {{ $project->created_at->format('d M Y') }}
                                                </span>

                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-lucide-heart class="w-4 h-4" />
                                                    {{ $project->likes ?? 0 }} Likes
                                                </span>

                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-lucide-message-circle class="w-4 h-4" />
                                                    {{ $project->comments ?? 0 }} Comments
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Actions --}}
                                    <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0">
                                        <a href="{{ $project->preview_url }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-brand rounded-lg hover:bg-brand-dark focus:ring-4 focus:ring-brand/30 transition">
                                            <x-lucide-external-link class="w-4 h-4" />
                                            Buka Proyek
                                        </a>

                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="previous()" :disabled="activeIndex === 0"
                                                class="p-2 rounded-lg text-body hover:bg-neutral-tertiary disabled:opacity-40 disabled:cursor-not-allowed transition"
                                                aria-label="Proyek sebelumnya">
                                                <x-lucide-chevron-left class="w-5 h-5" />
                                            </button>

                                            <button type="button" @click="next()" :disabled="activeIndex >= total - 1"
                                                class="p-2 rounded-lg text-body hover:bg-neutral-tertiary disabled:opacity-40 disabled:cursor-not-allowed transition"
                                                aria-label="Proyek berikutnya">
                                                <x-lucide-chevron-right class="w-5 h-5" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Slide Indicators --}}
                                <div class="flex items-center justify-center gap-1.5 mt-4">
                                    @foreach ($this->showcaseProjects as $index => $item)
                                        <button type="button" @click="goTo({{ $index }})"
                                            class="h-1.5 rounded-full transition-all duration-300"
                                            :class="activeIndex === {{ $index }} ?
                                                'w-7 bg-brand' :
                                                'w-1.5 bg-neutral-quaternary hover:bg-neutral-tertiary'"
                                            aria-label="Lihat proyek {{ $index + 1 }}"></button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                    </section>
                @endforeach

            </div>

        @endif

    </main>

    <style>
        .showcase-track {
            scrollbar-width: none;
            -ms-overflow-style: none;
            overscroll-behavior-x: contain;
        }

        .showcase-track::-webkit-scrollbar {
            display: none;
        }
    </style>


    <style>
        .showcase-track {
            scrollbar-width: none;
            -ms-overflow-style: none;
            touch-action: pan-y pan-x;
        }

        .showcase-track::-webkit-scrollbar {
            display: none;
        }
    </style>

</div>
