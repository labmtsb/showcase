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
                        @php
                            $shareUrl = $project->preview_url;
                            $shareTitle = $project->project_name;
                            $shareDescription = $project->description
                                ? \Illuminate\Support\Str::limit(strip_tags($project->description), 150)
                                : 'Lihat hasil proyek ini di Showcase.';

                            $shareText = $shareTitle . ' - ' . $shareDescription . ' ' . $shareUrl;
                        @endphp

                        <div class="shrink-0 border-t border-default bg-neutral-primary-soft shadow-lg">
                            <div class="mx-auto max-w-7xl px-3 py-4 sm:px-6 sm:py-5">

                                <div class="flex flex-col gap-4">

                                    {{-- Project Header --}}
                                    <div class="flex items-start gap-3">

                                        <img src="{{ $project->user->avatar ? asset($project->user->avatar) : asset('images/default-avatar.png') }}"
                                            alt="{{ $project->user->name }}"
                                            class="size-11 shrink-0 rounded-full border border-default object-cover sm:size-12">

                                        <div class="min-w-0 flex-1">

                                            <div class="flex flex-wrap items-center gap-2">
                                                <h2 class="truncate text-base font-bold text-heading sm:text-lg">
                                                    {{ $project->project_name }}
                                                </h2>

                                                <span
                                                    class="inline-flex shrink-0 items-center rounded-full bg-success/10 px-2 py-0.5 text-xs font-medium text-success">
                                                    Public
                                                </span>
                                            </div>

                                            <p class="mt-0.5 text-sm text-body">
                                                By {{ $project->user->name }}
                                            </p>

                                            @if ($project->description)
                                                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-body">
                                                    {{ $project->description }}
                                                </p>
                                            @endif

                                            {{-- Project Metadata --}}
                                            <div class="mt-3 flex flex-wrap items-center gap-2">

                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-secondary-soft px-2.5 py-1.5 text-xs font-medium text-body">
                                                    <x-lucide-graduation-cap class="size-3.5" />
                                                    {{ $project->grade ?? '0' }}
                                                </span>

                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-secondary-soft px-2.5 py-1.5 text-xs font-medium text-body">
                                                    <x-lucide-clock class="size-3.5" />
                                                    {{ $project->created_at->diffForHumans() }}
                                                </span>

                                            </div>
                                        </div>
                                    </div>

                                    {{-- Interaction & Action Bar --}}
                                    <div
                                        class="flex flex-col gap-3 border-t border-default pt-3 sm:flex-row sm:items-center sm:justify-between">

                                        {{-- Like & Comment --}}
                                        <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">

                                            {{-- Like --}}
                                            @auth
                                                <button type="button" wire:click="toggleLike({{ $project->id }})"
                                                    wire:key="like-project-{{ $project->id }}"
                                                    wire:loading.attr="disabled"
                                                    wire:target="toggleLike({{ $project->id }})"
                                                    aria-pressed="{{ $project->is_liked ? 'true' : 'false' }}"
                                                    aria-label="{{ $project->is_liked ? 'Batalkan suka' : 'Sukai proyek' }}"
                                                    class="group inline-flex min-h-11 items-center justify-center gap-2 rounded-xl
                                                        border px-4 py-2.5 text-sm font-semibold transition
                                                        disabled:cursor-wait disabled:opacity-50
                                                        {{ $project->is_liked
                                                            ? 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-400'
                                                            : 'border-default bg-neutral-primary-soft text-body hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:hover:border-rose-500/20 dark:hover:bg-rose-500/10 dark:hover:text-rose-400' }}">
                                                    <x-lucide-heart
                                                        class="size-5 transition-transform group-hover:scale-110 {{ $project->is_liked ? 'fill-current' : '' }}" />

                                                    <span>{{ number_format($project->likes) }}</span>
                                                    <span>Like</span>
                                                </button>
                                            @else
                                                <a href="{{ route('login') }}"
                                                    class="group inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-default bg-neutral-primary-soft px-4 py-2.5 text-sm font-semibold text-body transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 dark:hover:border-rose-500/20 dark:hover:bg-rose-500/10 dark:hover:text-rose-400">
                                                    <x-lucide-heart
                                                        class="size-5 transition-transform group-hover:scale-110" />
                                                    <span>{{ number_format($project->likes) }}</span>
                                                    <span>Like</span>
                                                </a>
                                            @endauth

                                            {{-- Comment --}}
                                            <button type="button" wire:click="openComments({{ $project->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="openComments({{ $project->id }})"
                                                class="group inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-default bg-neutral-primary-soft px-4 py-2.5 text-sm font-semibold text-body transition hover:border-brand/30 hover:bg-brand/5 hover:text-brand disabled:cursor-wait disabled:opacity-50">
                                                <span wire:loading.remove
                                                    wire:target="openComments({{ $project->id }})"
                                                    class="inline-flex items-center gap-2">
                                                    <x-lucide-message-circle
                                                        class="size-5 transition-transform group-hover:scale-110" />
                                                    <span>{{ number_format($project->comments) }}</span>
                                                    <span>Comment</span>
                                                </span>

                                                <span wire:loading.flex
                                                    wire:target="openComments({{ $project->id }})"
                                                    class="hidden items-center gap-2">
                                                    <x-lucide-loader-circle class="size-5 animate-spin" />
                                                    <span>Loading...</span>
                                                </span>
                                            </button>
                                        </div>

                                        {{-- Project Actions --}}
                                        <div class="flex items-center justify-between gap-2 sm:justify-end">

                                            <div class="flex items-center gap-2">

                                                {{-- Open Project --}}
                                                <a href="{{ $project->preview_url }}" target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-brand px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-4 focus:ring-brand/30 sm:px-4">
                                                    <x-lucide-external-link class="size-4" />
                                                    <span>Open Project</span>
                                                </a>

                                                {{-- Share --}}
                                                <div x-data="{
                                                    open: false,
                                                    url: @js($shareUrl),
                                                    title: @js($shareTitle),
                                                    text: @js($shareText),
                                                
                                                    async share() {
                                                        if (navigator.share) {
                                                            try {
                                                                await navigator.share({
                                                                    title: this.title,
                                                                    text: this.text,
                                                                    url: this.url
                                                                });
                                                            } catch (error) {
                                                                if (error.name !== 'AbortError') {
                                                                    this.open = !this.open;
                                                                }
                                                            }
                                                        } else {
                                                            this.open = !this.open;
                                                        }
                                                    },
                                                
                                                    async copyLink() {
                                                        try {
                                                            await navigator.clipboard.writeText(this.url);
                                                            this.open = false;
                                                            window.dispatchEvent(new CustomEvent('notify', {
                                                                detail: {
                                                                    message: 'Link berhasil disalin.',
                                                                    variant: 'success'
                                                                }
                                                            }));
                                                        } catch (error) {
                                                            window.prompt('Salin link berikut:', this.url);
                                                        }
                                                    }
                                                }" @keydown.escape.window="open = false"
                                                    class="relative">
                                                    <button type="button" @click="share()"
                                                        :aria-expanded="open.toString()" aria-label="Bagikan proyek"
                                                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-default bg-neutral-primary-soft px-3.5 py-2 text-sm font-semibold text-body transition hover:bg-neutral-secondary-medium focus:outline-none focus:ring-4 focus:ring-brand/20">
                                                        <x-lucide-share-2 class="size-4" />
                                                        <span class="hidden sm:inline">Share</span>
                                                    </button>

                                                    {{-- Share Dropdown --}}
                                                    <div x-cloak x-show="open" x-transition.origin.top.right
                                                        @click.outside="open = false"
                                                        class="absolute bottom-full right-0 z-50 mb-2 w-56 overflow-hidden rounded-xl border border-default bg-neutral-primary-soft p-2 shadow-xl">
                                                        <p
                                                            class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-body">
                                                            Share this project
                                                        </p>

                                                        <a href="https://wa.me/?text={{ urlencode($shareText) }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-body transition hover:bg-neutral-secondary-medium">
                                                            <x-lucide-message-circle class="size-4 text-success" />
                                                            WhatsApp
                                                        </a>

                                                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-body transition hover:bg-neutral-secondary-medium">
                                                            <x-lucide-facebook class="size-4 text-brand" />
                                                            Facebook
                                                        </a>

                                                        <a href="https://t.me/share/url?url={{ urlencode($shareUrl) }}&text={{ urlencode($shareTitle) }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-body transition hover:bg-neutral-secondary-medium">
                                                            <x-lucide-send class="size-4 text-sky-500" />
                                                            Telegram
                                                        </a>

                                                        <div class="my-1 border-t border-default"></div>

                                                        <button type="button" @click="copyLink()"
                                                            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm text-body transition hover:bg-neutral-secondary-medium">
                                                            <x-lucide-copy class="size-4" />
                                                            Copy link
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Carousel Navigation --}}
                                            <div class="flex shrink-0 items-center gap-1 border-l border-default pl-2">
                                                <button type="button" @click="previous()"
                                                    :disabled="activeIndex === 0" aria-label="Proyek sebelumnya"
                                                    class="rounded-lg p-2 text-body transition hover:bg-neutral-tertiary disabled:cursor-not-allowed disabled:opacity-40">
                                                    <x-lucide-chevron-left class="size-5" />
                                                </button>

                                                <button type="button" @click="next()"
                                                    :disabled="activeIndex >= total - 1" aria-label="Proyek berikutnya"
                                                    class="rounded-lg p-2 text-body transition hover:bg-neutral-tertiary disabled:cursor-not-allowed disabled:opacity-40">
                                                    <x-lucide-chevron-right class="size-5" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Slide Indicators --}}
                                    <div class="flex items-center justify-center gap-1.5">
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
