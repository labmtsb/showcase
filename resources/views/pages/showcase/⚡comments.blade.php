<?php

use App\Models\Project;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Models\ProjectComment;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;

new class extends Component {
    use WithPagination;

    #[Locked]
    public ?int $projectId = null;

    #[Locked]
    public ?int $projectOwnerId = null;

    #[Locked]
    public bool $loadingComments = false;

    public bool $show = false;

    public string $body = '';

    #[Locked]
    public ?int $targetCommentId = null;

    #[Locked]
    public ?int $targetReplyId = null;

    /**
     * ID komentar parent yang sedang dibalas.
     */
    #[Locked]
    public ?int $replyingToCommentId = null;

    /**
     * Nama pengguna pemilik komentar yang sedang dibalas.
     */
    #[Locked]
    public ?string $replyingToName = null;

    #[Computed]
    public function project(): Project
    {
        return Project::query()->findOrFail($this->projectId);
    }

    /**
     * Membuka modal komentar untuk proyek tertentu.
     */
    #[On('open-project-comments')]
    public function open(int $projectId, ?int $commentId = null, ?int $replyId = null): void
    {
        $project = Project::query()->where('visibility', 'public')->findOrFail($projectId);

        $this->projectId = $project->id;
        $this->projectOwnerId = $project->user_id;

        $this->body = '';
        $this->targetCommentId = $commentId;
        $this->targetReplyId = $replyId;

        $this->resetValidation();

        // Default: mulai dari halaman pertama.
        $this->resetPage('commentsPage');

        /*
         * Jika notifikasi menunjuk komentar tertentu,
         * cari posisi komentar utama untuk menentukan halaman.
         */
        if ($commentId !== null) {
            $target = ProjectComment::query()
                ->where('project_id', $project->id)
                ->find($replyId ?? $commentId);

            if ($target) {
                $rootCommentId = $target->parent_id ?? $target->id;

                $rootComment = ProjectComment::query()->where('project_id', $project->id)->whereNull('parent_id')->find($rootCommentId);

                if ($rootComment) {
                    /*
                     * Urutan komentar mengikuti:
                     * latest() = created_at DESC.
                     *
                     * ID DESC digunakan sebagai urutan kedua
                     * apabila created_at sama.
                     */
                    $precedingComments = ProjectComment::query()
                        ->where('project_id', $project->id)
                        ->whereNull('parent_id')
                        ->where(function ($query) use ($rootComment) {
                            $query->where('created_at', '>', $rootComment->created_at)->orWhere(function ($query) use ($rootComment) {
                                $query->where('created_at', $rootComment->created_at)->where('id', '>', $rootComment->id);
                            });
                        })
                        ->count();

                    // Pagination modal: 8 komentar per halaman.
                    $page = intdiv($precedingComments, 8) + 1;

                    $this->setPage($page, 'commentsPage');
                }
            }
        }

        // Tampilkan modal dengan skeleton terlebih dahulu.
        $this->loadingComments = true;
        $this->show = true;

        unset($this->comments);
    }

    public function loadComments(): void
    {
        if (!$this->show || !$this->projectId) {
            return;
        }

        $this->loadingComments = false;

        unset($this->comments);

        // Beri tahu browser agar menggulir ke komentar tujuan.
        if ($this->targetCommentId !== null) {
            $this->dispatch('scroll-to-project-comment', commentId: $this->targetCommentId, replyId: $this->targetReplyId);
        }
    }

    /**
     * Mengambil komentar proyek.
     */
    #[Computed]
    public function comments()
    {
        return ProjectComment::query()
            ->where('project_id', $this->projectId)
            ->whereNull('parent_id')
            ->with(['user:id,name,avatar,role', 'replies.user:id,name,avatar,role'])
            ->latest()
            ->orderByDesc('id')
            ->paginate(8, ['*'], 'commentsPage');
    }

    /**
     * Menambahkan komentar atau balasan komentar.
     */
    public function addComment(NotificationService $notifications): void
    {
        abort_unless(Auth::check(), 401);

        $validated = $this->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        /*
         * Pastikan project masih tersedia.
         */
        $project = Project::query()->whereKey($this->projectId)->where('visibility', 'public')->firstOrFail();

        $actor = Auth::user();

        /*
         * Validasi komentar parent jika sedang membalas.
         */
        $parentComment = null;

        if ($this->replyingToCommentId !== null) {
            $parentComment = ProjectComment::query()->with('user')->whereKey($this->replyingToCommentId)->where('project_id', $project->id)->whereNull('parent_id')->firstOrFail();
        }

        /*
         * Tentukan penerima notifikasi.
         */
        $recipient = $parentComment?->user ?? $project->user;

        /*
         * Simpan komentar, update counter, dan buat notifikasi.
         */
        $comment = DB::transaction(function () use ($project, $actor, $parentComment, $validated, $recipient, $notifications) {
            $comment = new ProjectComment();

            $comment->project_id = $project->id;
            $comment->user_id = $actor->id;
            $comment->parent_id = $parentComment?->id;
            $comment->body = trim($validated['body']);

            $comment->save();

            /*
             * Tambahkan counter komentar project.
             * Termasuk komentar utama dan balasan.
             */
            Project::query()->whereKey($project->id)->increment('comments');

            /*
             * Jangan mengirim notifikasi kepada diri sendiri.
             */
            if ($recipient && $recipient->isNot($actor)) {
                $isReply = $parentComment !== null;

                /*
                 * Tentukan target komentar.
                 *
                 * Komentar biasa:
                 * comment_id = ID komentar baru.
                 *
                 * Balasan:
                 * comment_id = ID komentar parent.
                 * reply_id   = ID balasan baru.
                 */
                $targetCommentId = $isReply ? $parentComment->id : $comment->id;

                $targetReplyId = $isReply ? $comment->id : null;

                /*
                 * Buat URL tujuan notifikasi.
                 */
                $url =
                    route('showcase', [], false) .
                    '?' .
                    http_build_query(
                        array_filter(
                            [
                                'open_comments' => 1,
                                'project_id' => $project->id,
                                'comment_id' => $targetCommentId,
                                'reply_id' => $targetReplyId,
                            ],
                            fn($value) => $value !== null,
                        ),
                    );

                /*
                 * Kirim notifikasi.
                 */
                $notifications->send(
                    recipient: $recipient,
                    actor: $actor,
                    category: $isReply ? 'comment_reply' : 'project_comment',
                    title: $isReply ? 'New reply' : 'New comment',
                    message: $isReply ? "{$actor->name} replied to your comment." : "{$actor->name} commented on your project.",
                    url: $url,
                    extra: [
                        'project_id' => $project->id,
                        'project_name' => $project->project_name,
                        'comment_id' => $targetCommentId,
                        'reply_id' => $targetReplyId,
                        'comment_preview' => $comment->body,
                    ],
                );
            }

            return $comment;
        });

        /*
         * Bersihkan input dan mode reply.
         */
        $this->reset('body');

        $this->cancelReply();

        /*
         * Refresh daftar komentar dan counter.
         */
        unset($this->comments);

        $this->dispatch('project-comments-updated', projectId: $project->id);
    }

    /**
     * Menghapus komentar milik user yang sedang login.
     */
    public function deleteComment(int $commentId): void
    {
        abort_unless(Auth::check(), 403);

        DB::transaction(function () use ($commentId) {
            $project = Project::query()->lockForUpdate()->findOrFail($this->projectId);

            $comment = ProjectComment::query()->where('project_id', $project->id)->where('user_id', Auth::id())->findOrFail($commentId);

            /*
             * Hitung jumlah komentar yang akan dihapus.
             * Komentar utama beserta seluruh balasannya.
             */
            $deletedCount = 1;

            if ($comment->parent_id === null) {
                $deletedCount += $comment->replies()->count();
            }

            /*
             * Hapus komentar.
             */
            $comment->delete();

            /*
             * Kurangi counter project sesuai jumlah
             * komentar yang benar-benar dihapus.
             */
            Project::query()->whereKey($project->id)->where('comments', '>=', $deletedCount)->decrement('comments', $deletedCount);
        });

        unset($this->comments);

        $this->dispatch('project-comments-updated', projectId: $this->projectId);

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Comment successfully deleted.');
    }

    /**
     * Mengaktifkan mode balas komentar.
     */
    public function startReply(int $commentId): void
    {
        abort_unless(auth()->check(), 401);

        $comment = ProjectComment::query()->with('user:id,name')->where('id', $commentId)->where('project_id', $this->projectId)->whereNull('parent_id')->firstOrFail();

        $this->replyingToCommentId = $comment->id;
        $this->replyingToName = $comment->user->name;

        // Fokus tetap pada kolom input yang sama.
        $this->dispatch('focus-comment-input');
    }

    /**
     * Membatalkan mode balas komentar.
     */
    public function cancelReply(): void
    {
        $this->replyingToCommentId = null;
        $this->replyingToName = null;
    }

    /**
     * Menutup modal komentar.
     */
    public function close(): void
    {
        $this->show = false;

        $this->loadingComments = false;

        $this->projectId = null;
        $this->projectOwnerId = null;

        $this->targetCommentId = null;
        $this->targetReplyId = null;

        $this->body = '';

        $this->resetValidation();
        $this->resetPage('commentsPage');

        unset($this->comments);
    }
};
?>

<div>

    @if ($show)

        {{-- Modal Backdrop --}}
        <div x-data
            x-on:focus-comment-input.window="$nextTick(() => {
                document.getElementById('project-comment-body')?.focus();
            })"
            x-on:scroll-to-project-comment.window="
                $nextTick(() => {
                    const detail = $event.detail;

                    const targetId = detail.replyId
                        ? 'project-comment-reply-' + detail.replyId
                        : 'project-comment-' + detail.commentId;

                    const target = document.getElementById(targetId);

                    if (!target) return;

                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                    target.classList.add('notification-highlight');

                    setTimeout(() => {
                        target.classList.remove('notification-highlight');
                    }, 3500);
                });
            "
            wire:keydown.escape.window="close" wire:click.self="close"
            class="fixed inset-0 z-[100] flex items-center justify-center
            bg-gray-950/60 backdrop-blur-sm p-3 sm:p-6"
            role="presentation">

            {{-- Modal Container --}}
            <section wire:key="comments-modal-{{ $projectId }}"
                class="relative flex flex-col w-full max-w-2xl
                max-h-[90vh] overflow-hidden
                bg-white dark:bg-gray-900
                border border-gray-200 dark:border-gray-800
                rounded-2xl shadow-2xl"
                role="dialog" aria-modal="true" aria-labelledby="project-comments-title">

                {{-- Header --}}
                <div
                    class="flex items-center justify-between gap-4
                            px-5 py-4 sm:px-6
                            border-b border-gray-200 dark:border-gray-800">

                    <div class="min-w-0">
                        <h2 id="project-comments-title" class="text-lg font-semibold text-gray-900 dark:text-white">
                            Project Comments
                        </h2>

                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            Share your opinion and discuss this project.
                        </p>
                    </div>

                    <button type="button" wire:click="close"
                        class="shrink-0 flex items-center justify-center
                        size-9 rounded-lg
                        text-gray-500 hover:text-gray-900
                        hover:bg-gray-100
                        dark:text-gray-400 dark:hover:text-white
                        dark:hover:bg-gray-800 transition"
                        aria-label="Close modal">

                        <x-lucide-x class="w-5 h-5" />
                    </button>

                </div>

                {{-- Comment List --}}
                <div wire:init="loadComments" class="flex-1 min-h-0 overflow-y-auto px-5 py-5 sm:px-6">

                    {{-- Discussion Header --}}
                    <div class="flex items-center justify-between mb-5">

                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                            Discussion
                        </h3>

                        @if (!$loadingComments)
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ number_format($this->comments->total()) }} comment(s)
                            </span>
                        @else
                            <span class="inline-flex items-center gap-2 text-xs text-gray-400">
                                <x-lucide-loader-circle class="size-3.5 animate-spin" />
                                Loading comments...
                            </span>
                        @endif

                    </div>

                    @if ($loadingComments)

                        {{-- SKELETON LOADING --}}
                        <div class="space-y-6 animate-pulse">

                            @foreach (range(1, 4) as $item)
                                <div class="flex items-start gap-3">

                                    {{-- Avatar Skeleton --}}
                                    <div
                                        class="size-10 rounded-full
                                    bg-gray-200 dark:bg-gray-700 shrink-0">
                                    </div>

                                    <div class="flex-1 min-w-0 space-y-3">

                                        {{-- User Name --}}
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="h-3.5 w-28 rounded
                                            bg-gray-200 dark:bg-gray-700">
                                            </div>

                                            <div
                                                class="h-3 w-16 rounded
                                            bg-gray-100 dark:bg-gray-800">
                                            </div>
                                        </div>

                                        {{-- Comment Body --}}
                                        <div
                                            class="h-3 w-full rounded
                                        bg-gray-100 dark:bg-gray-800">
                                        </div>

                                        <div
                                            class="h-3 w-4/5 rounded
                                        bg-gray-100 dark:bg-gray-800">
                                        </div>

                                        {{-- Reply Skeleton --}}
                                        @if ($item % 2 === 0)
                                            <div
                                                class="ml-4 pl-4
                                            border-l-2 border-gray-200 dark:border-gray-700">

                                                <div class="flex items-start gap-2">

                                                    <div
                                                        class="size-8 rounded-full
                                                    bg-gray-200 dark:bg-gray-700 shrink-0">
                                                    </div>

                                                    <div class="flex-1 space-y-2">
                                                        <div
                                                            class="h-3 w-24 rounded
                                                        bg-gray-200 dark:bg-gray-700">
                                                        </div>

                                                        <div
                                                            class="h-3 w-full rounded
                                                        bg-gray-100 dark:bg-gray-800">
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        @endif

                                    </div>
                                </div>
                            @endforeach

                        </div>

                        {{-- Loading Message --}}
                        <div class="flex items-center justify-center gap-2 mt-8 text-sm text-gray-400">

                            <x-lucide-loader-circle class="size-4 animate-spin" />

                            Preparing discussion...
                        </div>
                    @else
                        {{-- COMMENT LIST --}}
                        @forelse ($this->comments as $comment)
                            <article wire:key="project-comment-{{ $comment->id }}" class="mb-6 last:mb-0">

                                {{-- KOMENTAR UTAMA --}}
                                <div class="flex items-start gap-3" id="project-comment-{{ $comment->id }}">

                                    {{-- Avatar --}}
                                    <img src="{{ $comment->user->avatar ? asset($comment->user->avatar) : asset('images/default-avatar.png') }}"
                                        alt="{{ $comment->user->name }}"
                                        class="size-10 rounded-full object-cover
                                        border border-gray-200 dark:border-gray-700 shrink-0">

                                    {{-- Comment Content --}}
                                    <div class="min-w-0 flex-1">

                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">

                                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                                                {{ $comment->user->name }}
                                            </h4>

                                            {{-- Admin Badge --}}
                                            @if ($comment->user->role == 'admin')
                                                <span
                                                    class="relative inline-flex items-center overflow-hidden rounded-full
                                                            text-xs font-medium px-2 py-1
                                                            text-green-800
                                                            bg-gradient-to-r from-emerald-200 via-emerald-100 to-emerald-200
                                                            bg-[length:200%_100%]
                                                            animate-[gradient_4s_linear_infinite]
                                                            shadow-[0_0_15px_rgba(16,185,129,.35)]
                                                            hover:shadow-[0_0_25px_rgba(16,185,129,.60)]
                                                            transition-all duration-300">

                                                    <span
                                                        class="absolute inset-0 -translate-x-full
                                                                bg-gradient-to-r from-transparent via-white/50 to-transparent
                                                                animate-[shiny_2.5s_infinite]">
                                                    </span>

                                                    <span class="relative z-10">
                                                        admin
                                                    </span>
                                                </span>
                                            @endif

                                            {{-- Owner Badge --}}
                                            @if ((int) $comment->user_id === (int) $projectOwnerId)
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5
                                                rounded-full text-[10px] font-semibold
                                                text-blue-700 bg-blue-100
                                                dark:text-blue-300 dark:bg-blue-500/10">

                                                    <x-lucide-shield-check class="size-3" />
                                                    Owner
                                                </span>
                                            @endif

                                            {{-- Timestamp --}}
                                            <span class="text-xs text-gray-400 dark:text-gray-500"
                                                title="{{ $comment->created_at->format('d M Y H:i') }}">

                                                {{ $comment->created_at->diffForHumans() }}
                                            </span>

                                            {{-- Delete Own Comment --}}
                                            @if ((int) $comment->user_id === (int) auth()->id())
                                                <button type="button" wire:click="deleteComment({{ $comment->id }})"
                                                    wire:confirm="Apakah Anda yakin ingin menghapus komentar ini?"
                                                    wire:loading.attr="disabled"
                                                    wire:target="deleteComment({{ $comment->id }})"
                                                    class="inline-flex items-center gap-1
                                                    text-xs text-gray-400
                                                    hover:text-red-600 dark:hover:text-red-400
                                                    transition disabled:opacity-50">

                                                    <x-lucide-trash-2 class="size-3.5" />
                                                    Delete
                                                </button>
                                            @endif

                                        </div>

                                        {{-- Comment Body --}}
                                        <p class="text-sm leading-6 text-gray-700 dark:text-gray-300 break-words">
                                            {{ $comment->body }}
                                        </p>

                                        {{-- Reply Button --}}
                                        @auth
                                            <button type="button" wire:click="startReply({{ $comment->id }})"
                                                class="cursor-pointer inline-flex items-center gap-1 text-xs text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition">
                                                <x-lucide-reply class="size-3.5" />
                                                Reply
                                            </button>
                                        @endauth

                                    </div>
                                </div>

                                {{-- DAFTAR BALASAN --}}
                                @if ($comment->replies->isNotEmpty())
                                    <div class="relative ml-5 mt-4 pl-7 space-y-4">

                                        {{-- Garis Penghubung --}}
                                        <div
                                            class="absolute left-0 top-0 bottom-4
                                        border-l-2 border-gray-200 dark:border-gray-700">
                                        </div>

                                        @foreach ($comment->replies as $reply)
                                            <div wire:key="project-comment-reply-{{ $reply->id }}"
                                                id="project-comment-reply-{{ $reply->id }}"
                                                class="relative flex items-start gap-3">

                                                {{-- Connector --}}
                                                <div
                                                    class="absolute -left-7 top-4
                                                w-5 border-t-2 border-gray-200 dark:border-gray-700">
                                                </div>

                                                {{-- Reply Avatar --}}
                                                <img src="{{ $reply->user->avatar ? asset($reply->user->avatar) : asset('images/default-avatar.png') }}"
                                                    alt="{{ $reply->user->name }}"
                                                    class="size-8 rounded-full object-cover
                                                    border border-gray-200 dark:border-gray-700 shrink-0">

                                                {{-- Reply Content --}}
                                                <div
                                                    class="min-w-0 flex-1
                                                            rounded-xl bg-gray-50 dark:bg-gray-800/70
                                                            border border-gray-100 dark:border-gray-700/70
                                                            p-3">

                                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">

                                                        <h5 class="text-xs font-semibold text-gray-900 dark:text-white">
                                                            {{ $reply->user->name }}
                                                        </h5>

                                                        {{-- Admin Badge --}}
                                                        @if ($reply->user->role == 'admin')
                                                            <span
                                                                class="px-1.5 py-0.5 rounded-full
                                                            text-[10px] font-medium
                                                            text-green-800 bg-green-100
                                                            dark:text-green-300 dark:bg-green-500/10">

                                                                admin
                                                            </span>
                                                        @endif

                                                        {{-- Owner Badge --}}
                                                        @if ((int) $reply->user_id === (int) $projectOwnerId)
                                                            <span
                                                                class="inline-flex items-center gap-1
                                                            px-1.5 py-0.5 rounded-full
                                                            text-[10px] font-semibold
                                                            text-blue-700 bg-blue-100
                                                            dark:text-blue-300 dark:bg-blue-500/10">

                                                                <x-lucide-shield-check class="size-3" />
                                                                Owner
                                                            </span>
                                                        @endif

                                                        {{-- Timestamp --}}
                                                        <span class="text-[11px] text-gray-400 dark:text-gray-500"
                                                            title="{{ $reply->created_at->format('d M Y H:i') }}">

                                                            {{ $reply->created_at->diffForHumans() }}
                                                        </span>

                                                        {{-- Delete Own Reply --}}
                                                        @if ((int) $reply->user_id === (int) auth()->id())
                                                            <button type="button"
                                                                wire:click="deleteComment({{ $reply->id }})"
                                                                wire:confirm="Apakah Anda yakin ingin menghapus balasan ini?"
                                                                wire:loading.attr="disabled"
                                                                wire:target="deleteComment({{ $reply->id }})"
                                                                class="inline-flex items-center gap-1
                                                                text-[11px] text-gray-400
                                                                hover:text-red-600 dark:hover:text-red-400
                                                                transition disabled:opacity-50">

                                                                <x-lucide-trash-2 class="size-3" />
                                                                Delete
                                                            </button>
                                                        @endif

                                                    </div>

                                                    {{-- Reply Body --}}
                                                    <p
                                                        class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 break-words">
                                                        {{ $reply->body }}
                                                    </p>

                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                            </article>

                        @empty

                            {{-- EMPTY STATE --}}
                            <div class="flex flex-col items-center justify-center py-12 text-center">

                                <div
                                    class="flex items-center justify-center
                                            size-16 rounded-2xl
                                            bg-gray-100 dark:bg-gray-800 mb-4">

                                    <x-lucide-message-circle class="w-8 h-8 text-gray-400" />
                                </div>

                                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                                    No comments yet
                                </h4>

                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Be the first person to comment.
                                </p>

                            </div>
                        @endforelse

                        {{-- Pagination --}}
                        @if ($this->comments->hasPages())
                            <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-800">
                                {{ $this->comments->links() }}
                            </div>
                        @endif

                    @endif

                </div>

                {{-- Comment Form --}}
                <div
                    class="shrink-0 border-t border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900/80 px-5 py-4 sm:px-6">

                    @auth

                        <form wire:submit="addComment">

                            <label for="project-comment-body"
                                class="block text-sm font-semibold
                                text-gray-900 dark:text-white mb-2">

                                Write a comment
                            </label>

                            {{-- Reply Indicator --}}
                            @if ($replyingToCommentId)
                                <div
                                    class="flex items-center justify-between gap-3
                                            px-3 py-2 mb-2
                                            rounded-lg
                                            bg-blue-50 dark:bg-blue-500/10
                                            border border-blue-100 dark:border-blue-500/20">

                                    <div class="flex items-center gap-2 min-w-0">
                                        <x-lucide-reply class="size-4 text-blue-600 dark:text-blue-400 shrink-0" />

                                        <div class="min-w-0">
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                Replying to
                                            </p>

                                            <p class="text-sm font-semibold text-blue-700 dark:text-blue-300 truncate">
                                                {{ $replyingToName }}
                                            </p>
                                        </div>
                                    </div>

                                    <button type="button" wire:click="cancelReply"
                                        class="p-1.5 rounded-lg
                                                text-gray-400 hover:text-red-500
                                                hover:bg-red-50 dark:hover:bg-red-500/10
                                                transition"
                                        aria-label="Cancel reply">

                                        <x-lucide-x class="size-4" />
                                    </button>
                                </div>
                            @endif

                            <textarea id="project-comment-body" wire:model="body" rows="3" maxlength="2000"
                                placeholder="Share your thoughts about this project..."
                                class="block w-full resize-none rounded-xl
                                border border-gray-300 dark:border-gray-700
                                bg-white dark:bg-gray-950
                                px-4 py-3 text-sm
                                text-gray-900 dark:text-white
                                placeholder:text-gray-400
                                focus:border-blue-500 focus:ring-2
                                focus:ring-blue-500/20
                                transition">
                        </textarea>

                            @error('body')
                                <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror

                            <div class="flex items-center justify-between gap-3 mt-3">

                                <span class="text-xs text-gray-400">
                                    Maximum 2,000 characters
                                </span>

                                <button type="submit" wire:loading.attr="disabled" wire:target="addComment"
                                    class="inline-flex items-center justify-center
                                            gap-2 rounded-xl bg-blue-600
                                            px-4 py-2.5 text-sm font-semibold
                                            text-white hover:bg-blue-700
                                            focus:outline-none focus:ring-4
                                            focus:ring-blue-300
                                            dark:focus:ring-blue-800
                                            transition disabled:opacity-50
                                            disabled:cursor-wait">

                                    <span wire:loading.remove wire:target="addComment">
                                        <x-lucide-send class="w-4 h-4" />
                                    </span>

                                    <span wire:loading wire:target="addComment">
                                        <x-lucide-loader-circle class="w-4 h-4 animate-spin" />
                                    </span>

                                    <span wire:loading.remove wire:target="addComment">
                                        Send Comment
                                    </span>

                                    <span wire:loading wire:target="addComment">
                                        Sending...
                                    </span>

                                </button>

                            </div>

                        </form>
                    @else
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">

                            <div>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                    Want to join the discussion?
                                </p>

                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Please log in to add a comment.
                                </p>
                            </div>

                            <a href="{{ route('login') }}"
                                class="inline-flex items-center justify-center gap-2
                                rounded-xl bg-blue-600 px-4 py-2.5
                                text-sm font-semibold text-white
                                hover:bg-blue-700 transition">

                                <x-lucide-log-in class="w-4 h-4" />
                                Sign in
                            </a>

                        </div>

                    @endauth

                </div>

            </section>

        </div>

    @endif


    <style>
        @keyframes gradient {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        @keyframes shiny {
            from {
                transform: translateX(-150%);
            }

            to {
                transform: translateX(250%);
            }
        }

        .badge-success {
            position: relative;
            overflow: hidden;
            background: linear-gradient(90deg,
                    #bbf7d0,
                    #dcfce7,
                    #bbf7d0);
            background-size: 200% 100%;
            animation: gradient 3s linear infinite;
            box-shadow: 0 0 12px rgba(34, 197, 94, 0.4);
        }

        .badge-success::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg,
                    transparent,
                    rgba(255, 255, 255, 0.7),
                    transparent);
            animation: shiny 2.5s infinite;
        }

        .notification-highlight {
            position: relative;
            border-radius: 12px;
            animation: notification-pulse 1s ease-in-out 3;
        }

        @keyframes notification-pulse {

            0%,
            100% {
                background-color: transparent;
                box-shadow: 0 0 0 0 transparent;
            }

            50% {
                background-color: rgba(59, 130, 246, 0.12);
                box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .notification-highlight {
                animation: none;
                background-color: rgba(59, 130, 246, 0.12);
            }
        }
    </style>
</div>
