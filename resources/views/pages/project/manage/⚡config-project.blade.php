<?php

use Livewire\Component;
use App\Models\Project;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\IdEncoderService;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

new class extends Component {
    #[Locked]
    public int $projectId;

    public $project = null;

    public string $entry_point = '';

    public string $visibility = 'private';

    #[Locked]
    public ?string $shareUrl = null;

    #[Locked]
    public ?string $staticLink = null;

    /**
     * Initialize component.
     */
    public function mount($id): void
    {
        $this->project = Project::query()->where('user_id', auth()->id())->findOrFail($id);

        $this->projectId = $this->project->id;

        $this->entry_point = $this->project->entry_point;

        $this->visibility = $this->project->visibility;

        $this->staticLink = route('project.preview', [
            'user' => app(IdEncoderService::class)->encode($this->project->user_id),
            'project' => $this->project->slug . '/' . $this->project->entry_point,
        ]);

        $this->refreshShareUrl($this->project);
    }

    /**
     * Update project configuration.
     */

    public function update(): void
    {
        $validated = $this->validate([
            'entry_point' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9_-]+\.html?$/i'],

            'visibility' => ['required', Rule::in(['public', 'private', 'unlisted'])],
        ]);

        // Pastikan project milik user yang sedang login.
        $project = Project::query()->where('user_id', auth()->id())->findOrFail($this->projectId);

        // Pastikan entry point tersedia.
        $entryPath = sprintf('projects/%s/%s/%s', $project->user_id, $project->slug, $validated['entry_point']);

        if (!Storage::disk('local')->exists($entryPath)) {
            throw ValidationException::withMessages([
                'entry_point' => 'Entry point file does not exist.',
            ]);
        }

        // Simpan perubahan.
        $project = DB::transaction(function () use ($validated) {
            $project = Project::query()->where('user_id', auth()->id())->whereKey($this->projectId)->lockForUpdate()->firstOrFail();

            $project->entry_point = $validated['entry_point'];
            $project->visibility = $validated['visibility'];

            if ($validated['visibility'] === 'unlisted') {
                $token = $project->share_token;
                $hash = $project->share_token_hash;

                // Periksa token yang sudah ada.
                $tokenIsValid = $token && $hash && hash_equals($hash, hash('sha256', $token));

                // Generate hanya jika belum tersedia.
                if (!$tokenIsValid) {
                    $token = Str::random(64);

                    $project->share_token = $token;
                    $project->share_token_hash = hash('sha256', $token);
                }
            } else {
                // Cabut sharing link.
                $project->share_token = null;
                $project->share_token_hash = null;
            }

            $project->save();

            return $project;
        });

        // Perbarui sharing URL.
        $this->refreshShareUrl($project);

        $this->dispatch('toast', variant: 'success', title: 'Success!', message: 'Project configuration has been updated.');
    }

    /**
     * Generate sharing URL for current project.
     */
    private function refreshShareUrl(Project $project): void
    {
        $this->shareUrl = null;

        if ($project->visibility !== 'unlisted' || !$project->share_token || !$project->share_token_hash) {
            return;
        }

        // Verify stored token and hash.
        if (!hash_equals($project->share_token_hash, hash('sha256', $project->share_token))) {
            return;
        }

        $this->shareUrl = route('project.share', [
            'token' => $project->share_token,
            'user' => app(IdEncoderService::class)->encode($project->user_id),
            'project' => $project->slug,
        ]);
    }
};
?>


<div {{ $attributes->class(['w-full grid gap-4']) }}>

    <x-card size="full">

        {{-- Header --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="flex items-center justify-center size-9 rounded-lg bg-brand/10 text-brand">
                    <x-lucide-settings-2 class="size-5" />
                </div>

                <h5 class="text-xl font-semibold tracking-tight text-heading">
                    Project configurations
                </h5>
            </div>

            <p class="text-sm text-body">
                Configure your project entry point, visibility, and sharing settings.
            </p>
        </div>

        <form wire:submit="update" class="space-y-6">

            {{-- Project Entry Point --}}
            <section class="space-y-3">

                <div class="flex items-center gap-2">
                    <x-lucide-file-code class="size-4 text-body" />

                    <h6 class="text-sm font-semibold text-heading">
                        General settings
                    </h6>
                </div>

                <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft space-y-2">

                    <x-text-input name="entry_point" label="Project entry point" wire:model="entry_point" />

                    <p class="flex items-start gap-2 text-xs text-body">
                        <x-lucide-info class="size-4 shrink-0" />

                        <span>
                            The HTML file that will be loaded when someone opens your project.
                            Example: <code class="font-mono">index.html</code>
                        </span>
                    </p>

                </div>

            </section>

            {{-- Project Visibility --}}
            <section class="space-y-3">

                <div class="flex items-center gap-2">
                    <x-lucide-eye class="size-4 text-body" />

                    <h6 class="text-sm font-semibold text-heading">
                        Project visibility
                    </h6>
                </div>

                <div class="p-4 rounded-lg border border-default space-y-4">

                    <div>
                        <label for="visibility" class="block mb-2 text-sm font-medium text-heading">
                            Who can access this project?
                        </label>

                        <select id="visibility" wire:model="visibility"
                            class="block w-full px-3 py-2.5
                               bg-neutral-secondary-medium
                               border border-default-medium
                               text-heading text-sm rounded-lg
                               focus:ring-brand focus:border-brand shadow-xs">
                            <option value="public">Public</option>
                            <option value="private">Private</option>
                            <option value="unlisted">Unlisted</option>
                        </select>

                        @error('visibility')
                            <p class="mt-2 text-xs text-red-600 dark:text-red-400">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Visibility Description --}}
                    <div class="space-y-3">

                        <div class="flex items-start gap-3">
                            <x-lucide-globe class="size-4 mt-0.5 text-green-600 shrink-0" />

                            <div>
                                <p class="text-sm font-medium text-heading">
                                    Public
                                </p>

                                <p class="text-xs text-body">
                                    Anyone can discover and access your project.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <x-lucide-lock class="size-4 mt-0.5 text-red-500 shrink-0" />

                            <div>
                                <p class="text-sm font-medium text-heading">
                                    Private
                                </p>

                                <p class="text-xs text-body">
                                    Only you can access your project.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <x-lucide-link class="size-4 mt-0.5 text-blue-500 shrink-0" />

                            <div>
                                <p class="text-sm font-medium text-heading">
                                    Unlisted
                                </p>

                                <p class="text-xs text-body">
                                    Your project is accessible through its direct sharing link.
                                </p>
                            </div>
                        </div>

                    </div>

                </div>

            </section>

            {{-- Project Sharing Link --}}
            <section class="space-y-3">

                <div class="flex items-center gap-2">
                    <x-lucide-share-2 class="size-4 text-body" />

                    <h6 class="text-sm font-semibold text-heading">
                        Project sharing link
                    </h6>
                </div>

                <div class="p-4 rounded-lg border border-default space-y-4">

                    {{-- Status --}}
                    <div class="flex items-center justify-between gap-3">

                        <div>
                            <p class="text-sm font-medium text-heading">
                                Sharing link status
                            </p>

                            <p class="text-xs text-body mt-1">
                                Share your project with other people.
                            </p>
                        </div>

                        @if ($shareUrl)
                            <span
                                class="inline-flex items-center gap-1.5 shrink-0
                                     px-2.5 py-1 rounded-full
                                     bg-success-soft text-fg-success-strong
                                     text-xs font-medium">
                                <span class="size-1.5 rounded-full bg-green-500"></span>
                                Active
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 shrink-0
                                     px-2.5 py-1 rounded-full
                                     bg-danger-soft text-fg-danger-strong
                                     text-xs font-medium">
                                <span class="size-1.5 rounded-full bg-red-500"></span>
                                Inactive
                            </span>
                        @endif

                    </div>

                    {{-- Sharing URL --}}
                    <div x-data="{
                        copied: false,
                    
                        async copyLink() {
                            if (!@js((bool) $shareUrl)) return;
                    
                            try {
                                await navigator.clipboard.writeText(@js($shareUrl));
                    
                                this.copied = true;
                    
                                $dispatch('toast', {
                                    variant: 'success',
                                    title: 'Success!',
                                    message: 'Sharing link copied.'
                                });
                    
                                setTimeout(() => this.copied = false, 2000);
                    
                            } catch (error) {
                                $dispatch('toast', {
                                    variant: 'error',
                                    title: 'Copy failed!',
                                    message: 'Unable to copy sharing link.'
                                });
                            }
                        }
                    }" class="space-y-2">

                        <div class="flex flex-col sm:flex-row gap-2">

                            <input type="text" readonly value="{{ $shareUrl }}"
                                placeholder="No sharing link available"
                                class="block w-full min-w-0 px-3 py-2.5
                                   text-sm font-mono
                                   border border-default-medium rounded-lg
                                   bg-neutral-secondary-medium text-body
                                   focus:ring-2 focus:ring-brand focus:border-brand">

                            <button type="button" @click="copyLink()" @disabled(!$shareUrl)
                                class="inline-flex items-center justify-center gap-2
                                   shrink-0 px-4 py-2.5 text-sm font-medium
                                   rounded-lg text-white transition-colors
                                   {{ $shareUrl ? 'bg-brand hover:bg-brand-strong cursor-pointer' : 'bg-neutral-500 opacity-50 cursor-not-allowed' }}">
                                <template x-if="!copied">
                                    <span class="inline-flex items-center gap-2">
                                        <x-lucide-clipboard class="size-4" />
                                        Copy link
                                    </span>
                                </template>

                                <template x-if="copied">
                                    <span class="inline-flex items-center gap-2">
                                        <x-lucide-check class="size-4" />
                                        Copied
                                    </span>
                                </template>
                            </button>

                        </div>

                    </div>

                    {{-- Description --}}
                    <div class="flex items-start gap-2 text-xs text-body">
                        <x-lucide-info class="size-4 shrink-0 mt-0.5" />

                        <p>
                            Anyone with this link can access your project without signing in.
                            Keep this link private if you only want to share it with selected people.
                        </p>
                    </div>

                </div>

            </section>

            {{-- Submit --}}
            <div class="flex items-center justify-between gap-3 pt-4 border-t border-default">

                <p class="hidden sm:block text-xs text-body">
                    Make sure your configurations are correct before saving.
                </p>

                <div class="flex justify-end w-full sm:w-auto">
                    <x-button type="submit" label="Save" loading-label="Saving..." target="update" />
                </div>

            </div>

        </form>

    </x-card>



    <x-card size="full">

        {{-- Header --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="flex items-center justify-center size-9 rounded-lg bg-brand/10 text-brand">
                    <x-lucide-folder-code class="size-5" />
                </div>

                <h5 class="text-xl font-semibold tracking-tight text-heading">
                    Project informations
                </h5>
            </div>

            <p class="text-sm text-body">
                Your project information is displayed here.
            </p>
        </div>

        @island(name: 'project-information', lazy: true)

            {{-- Loading Placeholder --}}
            @placeholder
                <div class="space-y-5 animate-pulse">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach (range(1, 4) as $item)
                            <div class="p-4 rounded-lg border border-default space-y-3">
                                <div class="h-3 w-24 rounded bg-neutral-secondary-medium"></div>
                                <div class="h-5 w-3/4 rounded bg-neutral-secondary-medium"></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="p-4 rounded-lg border border-default space-y-3">
                        <div class="h-3 w-20 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-9 w-full rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <div class="p-4 rounded-lg border border-default space-y-3">
                        <div class="h-3 w-20 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-9 w-full rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <div class="h-4 w-40 rounded bg-neutral-secondary-medium"></div>

                </div>
            @endplaceholder

            @php
                $previewLink = route('preview', [
                    'id' => app(IdEncoderService::class)->encode($project->id),
                ]);
            @endphp

            <div class="space-y-5">

                {{-- Basic Information --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    {{-- Project Name --}}
                    <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft">
                        <div class="flex items-center gap-2 mb-2 text-body">
                            <x-lucide-folder class="size-4" />
                            <dt class="text-xs font-medium uppercase tracking-wide">
                                Project name
                            </dt>
                        </div>

                        <dd class="text-sm font-semibold text-heading break-words">
                            {{ $project->project_name }}
                        </dd>
                    </div>

                    {{-- Slug --}}
                    <div class="p-4 rounded-lg border border-default bg-neutral-primary-soft">
                        <div class="flex items-center gap-2 mb-2 text-body">
                            <x-lucide-link class="size-4" />
                            <dt class="text-xs font-medium uppercase tracking-wide">
                                Slug
                            </dt>
                        </div>

                        <dd class="text-sm font-medium text-heading break-all">
                            {{ $project->slug }}
                        </dd>
                    </div>

                </div>

                {{-- Project Path --}}
                <div class="p-4 rounded-lg border border-default">
                    <div class="flex items-center gap-2 mb-2 text-body">
                        <x-lucide-folder-open class="size-4" />

                        <dt class="text-xs font-medium uppercase tracking-wide">
                            Project path
                        </dt>
                    </div>

                    <dd class="text-sm font-mono text-heading break-all">
                        {{ $project->path }}
                    </dd>
                </div>

                {{-- Preview Link --}}
                <div class="p-4 rounded-lg border border-default">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2 text-body">
                            <x-lucide-external-link class="size-4" />

                            <dt class="text-xs font-medium uppercase tracking-wide">
                                Preview link
                            </dt>
                        </div>

                        <a href="{{ $previewLink }}" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-brand hover:underline shrink-0">
                            Open preview
                            <x-lucide-square-arrow-up-right class="size-3.5" />
                        </a>
                    </div>

                    <dd class="text-sm text-body break-all">
                        {{ $previewLink }}
                    </dd>
                </div>

                {{-- Static Link --}}
                <div class="p-4 rounded-lg border border-default">
                    <div class="flex items-center gap-2 mb-3 text-body">
                        <x-lucide-globe class="size-4" />

                        <dt class="text-xs font-medium uppercase tracking-wide">
                            Static link
                        </dt>
                    </div>

                    <dd>
                        <div x-data="{
                            copied: false,
                            async copyLink() {
                                try {
                                    await navigator.clipboard.writeText(@js($staticLink));
                        
                                    this.copied = true;
                        
                                    $dispatch('toast', {
                                        variant: 'success',
                                        title: 'Success!',
                                        message: 'Static link copied.'
                                    });
                        
                                    setTimeout(() => this.copied = false, 2000);
                                } catch (error) {
                                    $dispatch('toast', {
                                        variant: 'error',
                                        title: 'Copy failed!',
                                        message: 'Unable to copy static link.'
                                    });
                                }
                            }
                        }" class="flex flex-col sm:flex-row gap-2">
                            <input type="text" readonly value="{{ $staticLink }}"
                                class="block w-full min-w-0 px-3 py-2.5 text-sm font-mono
                                   border border-default-medium rounded-lg
                                   bg-neutral-secondary-medium text-body
                                   focus:ring-2 focus:ring-brand focus:border-brand">

                            <button type="button" @click="copyLink()"
                                class="inline-flex items-center justify-center gap-2 shrink-0
                                   px-4 py-2.5 text-sm font-medium rounded-lg
                                   bg-brand text-white hover:bg-brand-strong
                                   transition-colors cursor-pointer">
                                <template x-if="!copied">
                                    <span class="inline-flex items-center gap-2">
                                        <x-lucide-clipboard class="size-4" />
                                        Copy link
                                    </span>
                                </template>

                                <template x-if="copied">
                                    <span class="inline-flex items-center gap-2">
                                        <x-lucide-check class="size-4" />
                                        Copied
                                    </span>
                                </template>
                            </button>
                        </div>
                    </dd>
                </div>

                {{-- Created At --}}
                <div class="flex items-center gap-3 pt-2 border-t border-default">
                    <div
                        class="flex items-center justify-center size-9 rounded-lg bg-neutral-secondary-medium text-body shrink-0">
                        <x-lucide-calendar-days class="size-4" />
                    </div>

                    <div class="min-w-0">
                        <dt class="text-xs text-body mb-1">
                            Created at
                        </dt>

                        <dd class="text-sm font-medium text-heading">
                            {{ $project->created_at }}
                        </dd>
                    </div>
                </div>

            </div>

        @endisland

    </x-card>

</div>
