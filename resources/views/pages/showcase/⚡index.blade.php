<?php

use App\Models\User;
use Livewire\Component;
use App\Models\Project;
use App\Services\IdEncoderService;
use Livewire\Attributes\On;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Attributes\Computed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Services\NotificationService;
use App\Services\ShowcaseCacheService;

new class extends Component {
    public string $title = 'Showcase';

    public array $breadcrumb = [['name' => 'Showcase', 'url' => '#']];

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }

    public ?int $pendingCommentProjectId = null;
    public ?int $pendingCommentId = null;
    public ?int $pendingReplyId = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Jumlah batch yang sudah dimuat.
     */
    public int $loadedPages = 1;

    /**
     * Jumlah total proyek yang sudah dimuat ke slider.
     */
    public int $loadedCount = 0;

    /**
     * Penanda apakah masih ada proyek berikutnya.
     */
    public bool $hasMoreProjects = true;

    /**
     * Penanda proses loading.
     */
    public bool $isLoadingMore = false;

    /**
     * Jumlah proyek dalam setiap batch.
     */
    private int $perPage = 8;

    /**
     * Inisialisasi halaman Showcase.
     */
    public function mount(): void
    {
        $firstPage = $this->getCachedShowcasePage(1);

        $this->loadedCount = $firstPage['projects']->count();
        $this->hasMoreProjects = $firstPage['has_more'];

        // Periksa apakah halaman dibuka melalui notifikasi komentar.
        if (!request()->boolean('open_comments')) {
            return;
        }

        $projectId = request()->integer('project_id');
        $commentId = request()->integer('comment_id');
        $replyId = request()->integer('reply_id');

        if (!$projectId || !$commentId) {
            return;
        }

        $this->prepareNotificationProject($projectId, $commentId, $replyId ?: null);
    }

    private function prepareNotificationProject(int $projectId, int $commentId, ?int $replyId = null): void
    {
        // Pastikan proyek masih tersedia dan bersifat public.
        $exists = Project::query()->whereKey($projectId)->where('visibility', 'public')->exists();

        if (!$exists) {
            return;
        }

        /*
         * Pencarian proyek melalui notifikasi tidak boleh
         * terpengaruh oleh filter pencarian sebelumnya.
         */
        $this->search = '';

        $this->loadedPages = 1;

        $firstPage = $this->getCachedShowcasePage(1, null);

        $this->loadedCount = $firstPage['projects']->count();
        $this->hasMoreProjects = $firstPage['has_more'];

        $found = $firstPage['projects']->contains(fn($project) => (int) $project->id === $projectId);

        /*
         * Muat halaman berikutnya sampai proyek ditemukan
         * atau seluruh proyek sudah dimuat.
         */
        while (!$found && $this->hasMoreProjects) {
            $page = $this->loadedPages + 1;

            $pageData = $this->getCachedShowcasePage($page, null);

            $this->loadedPages = $page;

            $this->loadedCount += $pageData['projects']->count();

            $this->hasMoreProjects = $pageData['has_more'];

            $found = $pageData['projects']->contains(fn($project) => (int) $project->id === $projectId);
        }

        if (!$found) {
            return;
        }

        $this->pendingCommentProjectId = $projectId;
        $this->pendingCommentId = $commentId;
        $this->pendingReplyId = $replyId;

        unset($this->showcaseProjects);
    }

    public function openPendingNotificationComments(): void
    {
        if (!$this->pendingCommentProjectId || !$this->pendingCommentId) {
            return;
        }

        $projectId = $this->pendingCommentProjectId;
        $commentId = $this->pendingCommentId;
        $replyId = $this->pendingReplyId;

        // Buka modal komentar melalui event yang sudah tersedia.
        $this->openComments($projectId, $commentId, $replyId);

        // Kirim event untuk menggeser slider ke proyek tujuan.
        $this->dispatch('showcase-scroll-to-project', projectId: $projectId);

        $this->pendingCommentProjectId = null;
        $this->pendingCommentId = null;
        $this->pendingReplyId = null;
    }

    /**
     * Mengambil seluruh proyek yang sudah dimuat.
     */
    #[Computed]
    public function showcaseProjects(): Collection
    {
        $projects = collect();

        for ($page = 1; $page <= $this->loadedPages; $page++) {
            $data = $this->getCachedShowcasePage($page, $this->search);

            $projects = $projects->concat($data['projects']);
        }

        return $projects->values();
    }

    /**
     * Menangani perubahan kata kunci pencarian.
     */
    public function updatedSearch(): void
    {
        $this->loadedPages = 1;

        $data = $this->getCachedShowcasePage(1, $this->search);

        $this->loadedCount = $data['projects']->count();
        $this->hasMoreProjects = $data['has_more'];

        unset($this->showcaseProjects);
    }

    /**
     * Membuka modal komentar.
     */
    public function openComments(int $projectId, ?int $commentId = null, ?int $replyId = null): void
    {
        $this->dispatch('open-project-comments', projectId: $projectId, commentId: $commentId, replyId: $replyId);
    }

    /**
     * Memperbarui tampilan counter komentar.
     */
    #[On('project-comments-updated')]
    public function refreshProjectComments(int $projectId): void
    {
        unset($this->showcaseProjects);
    }

    /**
     * Mengambil proyek berdasarkan batch.
     *
     * Mode normal:
     * - Data statis proyek dan user disimpan dalam cache.
     *
     * Mode pencarian:
     * - Data diambil langsung dari MySQL.
     * - Tidak menggunakan cache batch Showcase.
     *
     * Counter likes/comments dan status is_liked selalu diambil
     * secara dinamis dari database.
     */
    private function getCachedShowcasePage(int $page, ?string $search = null): array
    {
        $showcaseCache = app(ShowcaseCacheService::class);

        $search = trim((string) $search);

        /*
         * Query pengambilan proyek.
         */
        $fetchProjects = function () use ($page, $search) {
            $query = Project::query()
                ->with(['user:id,name,avatar'])
                ->where('visibility', 'public');

            /*
             * Filter pencarian.
             */
            if ($search !== '') {
                $query->where(function ($query) use ($search) {
                    // Pencarian berdasarkan nama proyek.
                    $query
                        ->where('project_name', 'like', "%{$search}%")

                        // Pencarian berdasarkan nama pemilik proyek.
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        });
                });
            }

            /*
             * Ambil satu batch + satu data tambahan
             * untuk mengetahui apakah masih ada halaman berikutnya.
             */
            $projects = $query
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->offset(($page - 1) * $this->perPage)
                ->limit($this->perPage + 1)
                ->get();

            $hasMore = $projects->count() > $this->perPage;

            /*
             * Ambil maksimal sejumlah proyek per batch.
             * Simpan hanya atribut proyek dan user.
             */
            $projects = $projects
                ->take($this->perPage)
                ->map(
                    fn(Project $project) => [
                        'attributes' => $project->getAttributes(),
                        'user' => $project->user?->getAttributes(),
                    ],
                )
                ->values()
                ->all();

            return [
                'projects' => $projects,
                'has_more' => $hasMore,
            ];
        };

        /*
         * Ambil data statis dari cache jika tidak sedang mencari.
         */
        if ($search === '') {
            $cacheKey = $showcaseCache->pageCacheKey($page);

            $cachedData = Cache::remember($cacheKey, now()->addMinutes($showcaseCache->cacheTtl()), $fetchProjects);
        } else {
            /*
             * Pencarian selalu mengambil data terbaru dari MySQL.
             */
            $cachedData = $fetchProjects();
        }

        /*
         * Ambil ID proyek dari hasil query/cache.
         */
        $projectIds = collect($cachedData['projects'])->map(fn(array $item) => $item['attributes']['id'] ?? null)->filter()->values();

        $dynamicData = collect();

        /*
         * Ambil counter dan status like terbaru.
         */
        if ($projectIds->isNotEmpty()) {
            $dynamicData = Project::query()
                ->whereIn('id', $projectIds)
                ->where('visibility', 'public')
                ->withExists([
                    'likedByUsers as is_liked' => function ($query) {
                        $query->where('users.id', auth()->id() ?? 0);
                    },
                ])
                ->get(['id', 'likes', 'comments'])
                ->keyBy('id');
        }

        /*
         * Rekonstruksi model Eloquent.
         */
        $projects = collect($cachedData['projects'])
            ->map(function (array $item) use ($dynamicData) {
                $attributes = $item['attributes'];

                $projectId = (int) $attributes['id'];

                $dynamic = $dynamicData->get($projectId);

                /*
                 * Abaikan proyek yang sudah dihapus
                 * atau tidak lagi berstatus public.
                 */
                if (!$dynamic) {
                    return null;
                }

                /*
                 * Rekonstruksi model Project.
                 */
                $project = new Project()->newFromBuilder($attributes);

                /*
                 * Rekonstruksi relasi user.
                 */
                if ($item['user']) {
                    $user = new User()->newFromBuilder($item['user']);

                    $project->setRelation('user', $user);
                } else {
                    $project->setRelation('user', null);
                }

                /*
                 * Perbarui data dinamis.
                 */
                $project->setAttribute('likes', $dynamic->likes);
                $project->setAttribute('comments', $dynamic->comments);
                $project->setAttribute('is_liked', (bool) $dynamic->is_liked);

                /*
                 * Buat URL preview.
                 */
                $encodedUserId = app(IdEncoderService::class)->encode($project->user_id);

                $project->setAttribute(
                    'preview_url',
                    route('project.preview', [
                        'user' => $encodedUserId,
                        'project' => $project->slug,
                        'path' => $project->entry_point,
                    ]),
                );

                return $project;
            })
            ->filter()
            ->values();

        return [
            'projects' => $projects,
            'has_more' => $cachedData['has_more'],
        ];
    }

    /**
     * Memuat batch proyek berikutnya.
     */
    public function loadMoreProjects(): void
    {
        if ($this->isLoadingMore || !$this->hasMoreProjects) {
            return;
        }

        $this->isLoadingMore = true;

        try {
            $nextPage = $this->loadedPages + 1;

            $data = $this->getCachedShowcasePage($nextPage, $this->search);

            // Tidak ada data lagi.
            if ($data['projects']->isEmpty()) {
                $this->hasMoreProjects = false;

                return;
            }

            // Tambahkan jumlah batch yang sudah dimuat.
            $this->loadedPages = $nextPage;

            // Bersihkan hasil computed property sebelumnya.
            unset($this->showcaseProjects);

            // Perbarui jumlah proyek yang tersedia.
            $this->loadedCount = $this->showcaseProjects->count();

            // Perbarui status ketersediaan proyek berikutnya.
            $this->hasMoreProjects = $data['has_more'];
        } finally {
            $this->isLoadingMore = false;
        }
    }

    /**
     * Menginvalidasi cache Showcase.
     *
     * Panggil setelah proyek dibuat, diperbarui,
     * dihapus, atau visibilitasnya berubah.
     */
    public function invalidateShowcaseCache(): void
    {
        app(ShowcaseCacheService::class)->invalidate();

        $this->loadedPages = 1;

        unset($this->showcaseProjects);
    }

    /**
     * Menyukai atau membatalkan suka pada proyek.
     */
    public function toggleLike(int $projectId, NotificationService $notifications): void
    {
        abort_unless(Auth::check(), 401);

        $actor = Auth::user();

        DB::transaction(function () use ($projectId, $actor, $notifications) {
            /*
             * Pastikan project masih public dan kunci barisnya.
             */
            $project = Project::query()->with('user')->whereKey($projectId)->where('visibility', 'public')->lockForUpdate()->firstOrFail();

            $likeQuery = DB::table('project_likes')->where('project_id', $project->id)->where('user_id', $actor->id);

            $existingLike = $likeQuery->exists();

            if ($existingLike) {
                /*
                 * UNLIKE
                 */
                $deleted = $likeQuery->delete();

                if ($deleted > 0) {
                    Project::query()->whereKey($project->id)->where('likes', '>', 0)->decrement('likes');
                }

                return;
            }

            /*
             * LIKE
             */
            DB::table('project_likes')->insert([
                'project_id' => $project->id,
                'user_id' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Project::query()->whereKey($project->id)->increment('likes');

            /*
             * Kirim notifikasi kepada pemilik project.
             */
            $projectOwner = $project->user;

            if ($projectOwner && $projectOwner->isNot($actor)) {
                $notifications->send(
                    recipient: $projectOwner,
                    actor: $actor,
                    category: 'project_like',
                    title: 'New like',
                    message: "{$actor->name} liked your project.",
                    extra: [
                        'project_id' => $project->id,
                        'project_name' => $project->project_name,
                    ],
                );
            }
        });

        /*
         * Bersihkan computed property.
         */
        unset($this->showcaseProjects);
    }
};
?>



<div x-data="{
    activeIndex: 0,
    loadingMore: false,
    isFullscreen: false,

    get total() {
        return this.$wire.loadedCount;
    },

    get hasMore() {
        return this.$wire.hasMoreProjects;
    },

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
    },

    async onScroll() {
        this.activeIndex = Math.round(
            this.$refs.track.scrollLeft /
            this.$refs.track.clientWidth
        );

        if (
            this.total - this.activeIndex <= 3 &&
            this.hasMore &&
            !this.loadingMore
        ) {
            this.loadingMore = true;

            try {
                await this.$wire.loadMoreProjects();
            } finally {
                this.loadingMore = false;
            }
        }
    },

    async toggleFullscreen() {
        const container = this.$refs.showcaseContainer;

        if (!container) return;

        try {
            if (document.fullscreenElement === container) {
                await document.exitFullscreen();
            } else if (!document.fullscreenElement) {
                await container.requestFullscreen();
            }
        } catch (error) {
            console.error('Fullscreen error:', error);
        }
    }
}" x-ref="showcaseContainer"
    x-on:fullscreenchange.window="
        isFullscreen = document.fullscreenElement === $refs.showcaseContainer
    "
    x-on:showcase-scroll-to-project.window="
        $nextTick(() => {
            const target = document.getElementById(
                'showcase-project-' + $event.detail.projectId
            );

            target?.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest',
                inline: 'start'
            });
        })
    "
    wire:init="openPendingNotificationComments"
    class="showcase-container relative min-h-screen overflow-hidden bg-gray-950 text-white rounded-lg shadow-lg">

    @php
        $projects = $this->showcaseProjects;
    @endphp

    {{-- Showcase Header --}}
    <header
        class="relative z-30 h-16 px-4 sm:px-6 flex items-center justify-between gap-3
           border-b border-default bg-neutral-primary-soft/90 backdrop-blur-md">

        {{-- Logo --}}
        <a href="{{ route('showcase') }}" wire:navigate class="flex items-center gap-3 shrink-0">
            <div class="flex items-center justify-center w-9 h-9 bg-brand rounded-md">
                <x-lucide-layers class="w-5 h-5 text-white" />
            </div>
        </a>

        {{-- Project Search --}}
        <div class="relative flex-1 max-w-xl">
            <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                <x-lucide-search class="w-4 h-4 text-body" />
            </div>

            <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search projects..."
                autocomplete="off"
                class="block w-full h-10 ps-10 pe-10 text-sm
                        text-heading bg-neutral-primary
                        border border-default rounded-xl
                        placeholder:text-body
                        focus:ring-2 focus:ring-brand-medium
                        focus:border-brand transition" />

            @if ($search !== '')
                <button type="button" wire:click="$set('search', '')"
                    class="absolute inset-y-0 end-0 flex items-center pe-3
                   text-body hover:text-heading"
                    aria-label="Clear search">
                    <x-lucide-x class="w-4 h-4" />
                </button>
            @endif
        </div>

        {{-- Header Actions --}}
        <div class="flex items-center gap-3 shrink-0">

            {{-- Public Gallery Status --}}
            <span class="hidden sm:inline-flex items-center gap-2 text-xs text-body">
                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                Public Gallery
            </span>

            {{-- Project Count --}}
            <span
                class="px-3 py-1.5 text-xs font-medium rounded-full bg-neutral-tertiary text-heading border border-default">
                {{ $loadedCount }} {{ $search !== '' ? 'Results' : 'Projects' }}
            </span>

            {{-- Fullscreen Button --}}
            <button type="button" @click="toggleFullscreen()"
                class="inline-flex items-center justify-center gap-2
                   h-9 px-3 rounded-lg text-sm font-medium text-body
                   bg-neutral-tertiary border border-default
                   hover:bg-neutral-secondary transition"
                :aria-label="isFullscreen ? 'Keluar dari fullscreen' : 'Masuk fullscreen'"
                :title="isFullscreen ? 'Keluar dari fullscreen' : 'Fullscreen'">
                <template x-if="!isFullscreen">
                    <x-lucide-maximize class="w-4 h-4" />
                </template>

                <template x-if="isFullscreen">
                    <x-lucide-minimize class="w-4 h-4" />
                </template>

                <span class="hidden sm:inline" x-text="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"></span>
            </button>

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
            <div x-ref="track" x-on:scroll.debounce.150ms="onScroll()"
                class="showcase-track absolute inset-0 flex
           overflow-x-auto overflow-y-hidden
           snap-x snap-mandatory scroll-smooth">

                @foreach ($this->showcaseProjects as $index => $project)
                    <section wire:key="showcase-project-{{ $project->id }}" id="showcase-project-{{ $project->id }}"
                        class="flex flex-col shrink-0 w-full h-full snap-start snap-always">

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
                                <div class="relative flex-1 min-h-0 bg-white overflow-hidden">

                                    {{-- Iframe --}}
                                    <iframe src="{{ $project->preview_url }}"
                                        title="Preview {{ $project->project_name }}"
                                        loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                                        sandbox="allow-scripts allow-forms" referrerpolicy="no-referrer"
                                        class="w-full h-full border-0 bg-white"></iframe>

                                    {{-- Previous Button --}}
                                    <button type="button" @click="previous()" x-show="activeIndex > 0"
                                        x-transition.opacity
                                        class="absolute left-4 top-1/2 -translate-y-1/2 z-20
                                                flex items-center justify-center w-11 h-11 rounded-full
                                                bg-neutral-primary-soft/90 border border-default shadow-lg
                                                text-heading hover:bg-neutral-tertiary transition"
                                        aria-label="Proyek sebelumnya">
                                        <x-lucide-chevron-left class="w-6 h-6" />
                                    </button>

                                    {{-- Next Button --}}
                                    <button type="button" @click="next()" x-show="activeIndex < total - 1"
                                        x-transition.opacity
                                        class="absolute right-4 top-1/2 -translate-y-1/2 z-20
                                                flex items-center justify-center w-11 h-11 rounded-full
                                                bg-neutral-primary-soft/90 border border-default shadow-lg
                                                text-heading hover:bg-neutral-tertiary transition"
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
                                            <div class="flex flex-wrap items-center gap-2 mt-4">

                                                {{-- Grade --}}
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium text-body bg-neutral-secondary-soft rounded-lg">

                                                    <x-lucide-graduation-cap class="w-4 h-4" />

                                                    {{ $project->grade ?? 'Umum' }}
                                                </span>

                                                {{-- Created Date --}}
                                                <span
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium text-body bg-neutral-secondary-soft rounded-lg">

                                                    <x-lucide-clock class="w-4 h-4" />

                                                    {{ $project->created_at->diffForHumans() }}
                                                </span>

                                                {{-- Like Button --}}
                                                @auth
                                                    <button type="button" wire:click="toggleLike({{ $project->id }})"
                                                        wire:key="like-project-{{ $project->id }}"
                                                        wire:loading.attr="disabled"
                                                        wire:target="toggleLike({{ $project->id }})"
                                                        aria-pressed="{{ $project->is_liked ? 'true' : 'false' }}"
                                                        aria-label="{{ $project->is_liked ? 'Batalkan suka' : 'Sukai proyek' }}"
                                                        class="cursor-pointer group inline-flex items-center gap-1.5 px-2.5 py-1.5
                                                            text-xs font-semibold rounded-lg border transition-all duration-200
                                                            disabled:opacity-50 disabled:cursor-wait
                                                            {{ $project->is_liked
                                                                ? 'text-rose-600 bg-rose-50 border-rose-200 dark:text-rose-400 dark:bg-rose-500/10 dark:border-rose-500/20'
                                                                : 'text-body bg-transparent border-default hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200 dark:hover:text-rose-400 dark:hover:bg-rose-500/10 dark:hover:border-rose-500/20' }}">

                                                        <x-lucide-heart
                                                            class="w-4 h-4 transition-transform duration-200 group-hover:scale-110 {{ $project->is_liked ? 'fill-current' : '' }}" />

                                                        <span>{{ number_format($project->likes) }}</span>

                                                        <span>Likes</span>
                                                    </button>
                                                @else
                                                    <a href="{{ route('login') }}"
                                                        class="group inline-flex items-center gap-1.5 px-2.5 py-1.5
                                                                text-xs font-semibold text-body rounded-lg border border-default
                                                                hover:text-rose-600 hover:bg-rose-50 hover:border-rose-200
                                                                dark:hover:text-rose-400 dark:hover:bg-rose-500/10 transition">

                                                        <x-lucide-heart
                                                            class="w-4 h-4 group-hover:scale-110 transition-transform" />

                                                        <span>{{ number_format($project->likes) }}</span>
                                                        <span>Likes</span>
                                                    </a>
                                                @endauth

                                                {{-- Comment Button --}}

                                                <button type="button" wire:click="openComments({{ $project->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="openComments({{ $project->id }})"
                                                    class="group inline-flex items-center gap-1.5 px-2.5 py-1.5
                                                            text-xs font-semibold text-body rounded-lg border border-default
                                                            hover:text-brand hover:bg-brand/5 hover:border-brand/30
                                                            transition-all duration-200
                                                            disabled:opacity-60 disabled:cursor-wait">

                                                    {{-- Normal State --}}
                                                    <span wire:loading.remove
                                                        wire:target="openComments({{ $project->id }})"
                                                        class="inline-flex items-center gap-1.5">

                                                        <x-lucide-message-circle
                                                            class="w-4 h-4 transition-transform duration-200 group-hover:scale-110" />

                                                        <span>{{ number_format($project->comments) }}</span>
                                                        <span>Comments</span>

                                                    </span>

                                                    {{-- Loading State --}}
                                                    <span wire:loading.flex
                                                        wire:target="openComments({{ $project->id }})"
                                                        class="items-center gap-1.5">

                                                        <x-lucide-loader-circle class="w-4 h-4 animate-spin" />

                                                        <span>Loading...</span>

                                                    </span>

                                                </button>


                                            </div>

                                        </div>
                                    </div>

                                    {{-- Actions --}}
                                    <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0">
                                        <a href="{{ $project->preview_url }}" target="_blank"
                                            rel="noopener noreferrer"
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

                                            <button type="button" @click="next()"
                                                :disabled="activeIndex >= total - 1"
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

            {{-- Modal comments --}}
            <livewire:pages::showcase.comments />

        @endif

    </main>

    <style>
        /* Showcase fullscreen */
        .showcase-container:fullscreen {
            width: 100%;
            height: 100%;
            min-height: 0;
            max-width: none;
            max-height: none;
            overflow: hidden;
            border-radius: 0;
            background: var(--color-neutral-primary-soft);
        }

        /* Fullscreen backdrop */
        .showcase-container:fullscreen::backdrop {
            background: var(--color-neutral-primary-soft);
        }

        /* Slider */
        .showcase-track {
            scrollbar-width: none;
            -ms-overflow-style: none;
            overscroll-behavior-x: contain;
            touch-action: pan-y pan-x;
        }

        .showcase-track::-webkit-scrollbar {
            display: none;
        }
    </style>

</div>
