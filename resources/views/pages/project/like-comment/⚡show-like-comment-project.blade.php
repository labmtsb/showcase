<?php

use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use App\Services\IdEncoderService;

new class extends Component {
    public string $title = 'Likes and Comments';

    public $project = null;

    #[Locked]
    public int $projectId;

    public int $likesLimit = 10;

    public int $commentsLimit = 5;

    public ?int $replyingTo = null;

    public string $replyBody = '';

    public array $breadcrumb = [
        [
            'name' => 'Projects',
            'url' => '/projects',
        ],
        [
            'name' => 'Likes and Comments',
            'url' => '#',
        ],
    ];

    public function mount($id)
    {
        $id = app(IdEncoderService::class)->decode($id);

        $this->project = Project::where('user_id', Auth::id())->findOrFail($id);

        array_push($this->breadcrumb, ['name' => $this->project->project_name, 'url' => '#']);

        $this->projectId = $id;
    }

    public function rendering($view)
    {
        $view->layoutData([
            'title' => $this->title,
            'breadcrumb' => $this->breadcrumb,
        ]);
    }

    #[Computed]
    public function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    #[Computed]
    public function isOwner(): bool
    {
        return auth()->check() && $this->project->user_id === auth()->id();
    }

    /**
     * Daftar pengguna yang menyukai proyek.
     */
    #[Computed]
    public function likes(): array
    {
        $users = $this->project
            ->likedByUsers()
            ->orderByPivot('created_at', 'desc')
            ->limit($this->likesLimit + 1)
            ->get(['users.id', 'users.name', 'users.avatar', 'users.role']);

        return [
            'items' => $users->take($this->likesLimit),
            'hasMore' => $users->count() > $this->likesLimit,
        ];
    }

    /**
     * Daftar komentar utama beserta balasannya.
     */
    #[Computed]
    public function comments(): array
    {
        $comments = ProjectComment::query()
            ->where('project_id', $this->projectId)
            ->whereNull('parent_id')
            ->with(['user:id,name,avatar,role', 'replies'])
            ->latest()
            ->limit($this->commentsLimit + 1)
            ->get();

        return [
            'items' => $comments->take($this->commentsLimit),
            'hasMore' => $comments->count() > $this->commentsLimit,
        ];
    }

    /**
     * Memuat lebih banyak pengguna yang menyukai.
     */
    public function loadMoreLikes(): void
    {
        $this->likesLimit += 10;

        unset($this->likes);
    }

    /**
     * Memuat lebih banyak komentar.
     */
    public function loadMoreComments(): void
    {
        $this->commentsLimit += 5;

        unset($this->comments);
    }

    /**
     * Membuka form balasan.
     */
    public function startReply(int $commentId): void
    {
        abort_unless($this->isOwner, 403);

        $comment = ProjectComment::query()->where('project_id', $this->projectId)->whereNull('parent_id')->findOrFail($commentId);

        $this->replyingTo = $comment->id;

        $this->replyBody = '';
        $this->resetValidation();
    }

    /**
     * Membatalkan balasan.
     */
    public function cancelReply(): void
    {
        $this->replyingTo = null;
        $this->replyBody = '';

        $this->resetValidation();
    }

    /**
     * Mengirim balasan pemilik proyek.
     */
    public function sendReply(): void
    {
        abort_unless($this->isOwner, 403);

        $validated = $this->validate([
            'replyBody' => ['required', 'string', 'max:2000'],
        ]);

        $project = $this->project;

        $parentComment = ProjectComment::query()->where('project_id', $project->id)->whereNull('parent_id')->findOrFail($this->replyingTo);

        DB::transaction(function () use ($project, $parentComment, $validated) {
            // Pastikan kepemilikan masih valid.
            $currentProject = Project::query()->lockForUpdate()->findOrFail($project->id);

            abort_unless($currentProject->user_id === auth()->id(), 403);

            $parentComment->replies()->create([
                'project_id' => $currentProject->id,
                'user_id' => auth()->id(),
                'body' => trim($validated['replyBody']),
            ]);
        });

        $this->cancelReply();

        unset($this->comments);

        $this->dispatch('toast', variant: 'success', message: 'Reply sent successfully.');
    }
};
?>

<div>
    {{-- Page Header --}}
    <div class="flex justify-between items-start mb-4">
        <h2 class="text-xl font-semibold text-heading">
            Like and Comments
        </h2>


        <a href="{{ route('projects') }}" wire:navigate
            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-body bg-neutral-primary-soft border border-default rounded-base hover:bg-neutral-secondary-soft transition-colors">
            <x-lucide-arrow-left class="w-4 h-4" />
            Back to Projects
        </a>
    </div>


    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {{-- CARD LIKES --}}
        <section
            class="bg-white dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm">

            <div class="flex items-center justify-between p-5 border-b border-gray-200 dark:border-neutral-700">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600">
                        <x-lucide-heart class="w-5 h-5" />
                    </div>

                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">
                            Likes
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Users who liked this project
                        </p>
                    </div>
                </div>

                <span class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                    {{ number_format($this->project->likes) }}
                </span>
            </div>

            <div class="p-5 space-y-4">

                @forelse($this->likes['items'] as $user)
                    <div wire:key="like-user-{{ $user->id }}" class="flex items-center gap-3">

                        <img src="{{ $user->avatar ? asset($user->avatar) : asset('images/default-avatar.png') }}"
                            alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover">

                        <div class="min-w-0 flex-1">
                            <span class="flex gap-2">
                                <p class="font-medium text-sm text-gray-900 dark:text-white truncate">
                                    {{ $user->name }}
                                </p>
                                @if ($user->role == 'admin')
                                    <span
                                        class="relative inline-flex items-center overflow-hidden rounded-full
                                                    text-xs font-medium px-2 py-1
                                                    text-green-800
                                                    bg-gradient-to-r from-green-200 via-green-100 to-green-200
                                                    bg-[length:200%_100%]
                                                    animate-[gradient_3s_linear_infinite]
                                                    shadow-[0_0_12px_rgba(34,197,94,0.45)  
                                                    bg-gradient-to-r from-emerald-200 via-emerald-100 to-emerald-200
                                                    bg-[length:200%_100%]
                                                    animate-[gradient_4s_linear_infinite]
                                                    shadow-[0_0_15px_rgba(16,185,129,.35)]
                                                    hover:shadow-[0_0_25px_rgba(16,185,129,.60)]
                                                    transition-all duration-300
                                                    
                                                    ">
                                        <span
                                            class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/50 to-transparent animate-[shiny_2.5s_infinite]"></span>
                                        <span class="relative z-10">
                                            admin
                                        </span>
                                    </span>
                                @endif
                            </span>
                            <p class="text-xs text-gray-500">
                                Liked this project
                            </p>
                        </div>

                        <x-lucide-heart class="w-4 h-4 text-rose-500 fill-rose-500" />
                    </div>
                @empty
                    <div class="text-center py-10">
                        <x-lucide-heart class="w-9 h-9 mx-auto text-gray-300 mb-3" />
                        <p class="text-sm text-gray-500">
                            No one has liked this project yet.
                        </p>
                    </div>
                @endforelse

                @if ($this->likes['hasMore'])
                    <button type="button" wire:click="loadMoreLikes" wire:loading.attr="disabled"
                        wire:target="loadMoreLikes"
                        class="w-full py-2.5 rounded-xl border border-gray-200 dark:border-neutral-700 text-sm font-medium hover:bg-gray-50 dark:hover:bg-neutral-800 disabled:opacity-50">

                        <span wire:loading.remove wire:target="loadMoreLikes">
                            Load more likes
                        </span>

                        <span wire:loading wire:target="loadMoreLikes">
                            Loading...
                        </span>
                    </button>
                @endif

            </div>
        </section>


        {{-- CARD COMMENTS --}}
        <section
            class="bg-white dark:bg-neutral-900 border border-gray-200 dark:border-neutral-700 rounded-2xl shadow-sm">

            <div class="flex items-center justify-between p-5 border-b border-gray-200 dark:border-neutral-700">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-600">
                        <x-lucide-message-circle class="w-5 h-5" />
                    </div>

                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">
                            Comments
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Discussions about this project
                        </p>
                    </div>
                </div>

                <span class="text-sm font-semibold text-gray-600 dark:text-gray-300">
                    {{ number_format($this->project->comments) }}
                </span>
            </div>

            <div class="p-5 space-y-6">

                @forelse($this->comments['items'] as $comment)
                    <article wire:key="project-comment-{{ $comment->id }}" class="space-y-3">

                        {{-- KOMENTAR UTAMA --}}
                        <div class="flex items-start gap-3">

                            <img src="{{ $comment->user->avatar ? asset($comment->user->avatar) : asset('images/default-avatar.png') }}"
                                alt="{{ $comment->user->name }}" class="w-10 h-10 rounded-full object-cover">

                            <div class="flex-1 min-w-0">

                                <div class="flex items-center flex-wrap gap-2">
                                    <span class="font-semibold text-sm text-gray-900 dark:text-white">
                                        {{ $comment->user->name }}
                                    </span>
                                    @if ($comment->user->role == 'admin')
                                        <span
                                            class="relative inline-flex items-center overflow-hidden rounded-full
                                                    text-xs font-medium px-2 py-1
                                                    text-green-800
                                                    bg-gradient-to-r from-green-200 via-green-100 to-green-200
                                                    bg-[length:200%_100%]
                                                    animate-[gradient_3s_linear_infinite]
                                                    shadow-[0_0_12px_rgba(34,197,94,0.45)  
                                                    bg-gradient-to-r from-emerald-200 via-emerald-100 to-emerald-200
                                                    bg-[length:200%_100%]
                                                    animate-[gradient_4s_linear_infinite]
                                                    shadow-[0_0_15px_rgba(16,185,129,.35)]
                                                    hover:shadow-[0_0_25px_rgba(16,185,129,.60)]
                                                    transition-all duration-300
                                                    
                                                    ">
                                            <span
                                                class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/50 to-transparent animate-[shiny_2.5s_infinite]"></span>
                                            <span class="relative z-10">
                                                admin
                                            </span>
                                        </span>
                                    @endif

                                    <span class="text-xs text-gray-400"
                                        title="{{ $comment->created_at->format('d M Y H:i') }}">
                                        {{ $comment->created_at->diffForHumans() }}
                                    </span>
                                </div>

                                <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line break-words">
                                    {{ $comment->body }}
                                </p>

                                {{-- TOMBOL BALAS --}}
                                @if ($this->isOwner)
                                    <button type="button" wire:click="startReply({{ $comment->id }})"
                                        class="cursor-pointer text-xs font-semibold text-blue-600 hover:text-blue-700 mt-2">

                                        <x-lucide-reply class="w-3.5 h-3.5 me-1 inline" />
                                        Reply to comment
                                    </button>
                                @endif

                            </div>
                        </div>

                        {{-- FORM BALASAN --}}
                        @if ($replyingTo === $comment->id)
                            <div class="ml-12 space-y-2">
                                <textarea wire:model="replyBody" rows="3" maxlength="2000" placeholder="Tulis balasan..."
                                    class="w-full rounded-xl border border-gray-200 dark:border-neutral-700 bg-transparent text-sm p-3 focus:ring-2 focus:ring-blue-500 dark:text-white"></textarea>

                                @error('replyBody')
                                    <p class="text-xs text-red-500">{{ $message }}</p>
                                @enderror

                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="cancelReply"
                                        class="cursor-pointer bg-neutral-primary-soft hover:bg-neutral-secondary-medium px-3 py-2 text-xs dark:text-white rounded-lg border border-gray-200 dark:border-neutral-700">
                                        Cancel
                                    </button>

                                    <button type="button" wire:click="sendReply" wire:loading.attr="disabled"
                                        wire:target="sendReply"
                                        class="cursor-pointer px-3 py-2 text-xs rounded-lg bg-blue-600 text-white disabled:opacity-50">

                                        <span wire:loading.remove wire:target="sendReply">
                                            Send a reply
                                        </span>

                                        <span wire:loading wire:target="sendReply">
                                            Sending...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- DAFTAR BALASAN --}}
                        @foreach ($comment->replies as $reply)
                            <div wire:key="comment-reply-{{ $reply->id }}" class="ml-12 flex items-start gap-3">

                                <img src="{{ $reply->user->avatar ? asset($reply->user->avatar) : asset('images/default-avatar.png') }}"
                                    alt="{{ $reply->user->name }}" class="w-8 h-8 rounded-full object-cover">

                                <div class="flex-1 min-w-0 bg-gray-50 dark:bg-neutral-800 rounded-xl p-3">

                                    <div class="flex items-center flex-wrap gap-2">
                                        <span class="font-semibold text-xs text-gray-900 dark:text-white">
                                            {{ $reply->user->name }}
                                        </span>

                                        <span class="text-xs text-gray-400">
                                            {{ $reply->created_at->diffForHumans() }}
                                        </span>

                                        @if ($reply->user_id === $this->project->user_id)
                                            <span class="text-xs text-blue-600 font-medium">
                                                Owner
                                            </span>
                                        @endif
                                    </div>

                                    <p
                                        class="text-sm text-gray-700 dark:text-gray-300 mt-1 whitespace-pre-line break-words">
                                        {{ $reply->body }}
                                    </p>

                                </div>
                            </div>
                        @endforeach

                    </article>

                    @if (!$loop->last)
                        <div class="border-b border-gray-100 dark:border-neutral-800"></div>
                    @endif

                @empty
                    <div class="text-center py-10">
                        <x-lucide-message-circle class="w-9 h-9 mx-auto text-gray-300 mb-3" />
                        <p class="text-sm text-gray-500">
                            There are no comments on this project yet.
                        </p>
                    </div>
                @endforelse

                @if ($this->comments['hasMore'])
                    <button type="button" wire:click="loadMoreComments" wire:loading.attr="disabled"
                        wire:target="loadMoreComments"
                        class="w-full py-2.5 rounded-xl border border-gray-200 dark:border-neutral-700 text-sm font-medium hover:bg-gray-50 dark:hover:bg-neutral-800 disabled:opacity-50">

                        <span wire:loading.remove wire:target="loadMoreComments">
                            Load more comments
                        </span>

                        <span wire:loading wire:target="loadMoreComments">
                            Loading...
                        </span>
                    </button>
                @endif

            </div>
        </section>

    </div>


</div>
