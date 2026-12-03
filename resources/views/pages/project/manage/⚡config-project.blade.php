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
        <h5 class="mb-3 text-2xl font-semibold tracking-tight text-heading leading-8">
            Project configurations
        </h5>

        <p class="text-body mb-6">
            Setup your project configurations.
        </p>


        <form wire:submit="update">

            {{-- Entry Point --}}
            <div class="space-y-2">
                <x-text-input name="entry_point" label="Project entry point" wire:model="entry_point" />
            </div>

            {{-- Visibility --}}
            <div class="mt-6">
                <label for="visibility" class="block mb-2.5 text-sm font-medium text-heading">
                    Project visibility
                </label>

                <select id="visibility" wire:model="visibility"
                    class="block w-full px-3 py-2.5 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs">
                    <option value="public">Public</option>
                    <option value="private">Private</option>
                    <option value="unlisted">Unlisted</option>
                </select>
            </div>

            {{-- Sharing Link --}}
            <div class="mt-6 ">

                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-semibold text-heading">
                        Project sharing link
                    </span>

                    <span
                        class="text-xs font-medium px-1.5 py-0.5 rounded-full {{ $shareUrl ? 'bg-success-soft text-fg-success-strong' : 'bg-danger-soft text-fg-danger-strong' }}">
                        {{ $shareUrl ? 'Active' : 'Non-active' }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" readonly value="{{ $shareUrl }}"
                        class="block w-full min-w-0 px-3 py-2 text-sm border border-default-medium rounded bg-neutral-secondary-medium text-body">

                    <button type="button" x-data
                        @click="
                                navigator.clipboard.writeText(@js($shareUrl))
                                    .then(() => {
                                        $dispatch('toast', {
                                            variant: 'success',
                                            title: 'Success!',
                                            message: 'Sharing link copied.'
                                        });
                                    });
                            "
                        class="shrink-0 px-4 py-2 text-sm font-medium rounded text-white {{ $shareUrl ? 'bg-brand cursor-pointer' : 'bg-neutral-600 cursor-not-allowed' }}">
                        <span class="inline-flex items-center gap-2">
                            <x-lucide-clipboard class="w-4 h-4" />
                        </span>
                    </button>
                </div>

                <p class="mt-3 text-xs text-body">
                    Anyone with this link can access your project without signing in.
                </p>

            </div>

            {{-- Submit --}}
            <div class="flex justify-end mt-6">
                <x-button type="submit" label="Save" loading-label="Saving..." target="update" />
            </div>

        </form>

    </x-card>

    <x-card size="full">
        <h5 class="mb-3 text-2xl font-semibold tracking-tight text-heading leading-8">
            Project informations
        </h5>

        <p class="text-body mb-6">
            Your project information is displyed here.
        </p>

        @island(name: 'informaion', lazy: true)
            @placeholder
                <dl class="max-w-md divide-y divide-default animate-pulse">

                    <!-- Name of project -->
                    <div class="flex flex-col pb-3">
                        <div class="h-3 w-25 mb-2 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-5 w-45 rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <!-- Slug -->
                    <div class="flex flex-col py-3">
                        <div class="h-3 w-12 mb-2 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-5 w-40 rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <!-- Path -->
                    <div class="flex flex-col py-3">
                        <div class="h-3 w-10 mb-2 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-5 w-full rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <!-- Link preview -->
                    <div class="flex flex-col py-3">
                        <div class="h-3 w-20 mb-2 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-5 w-full rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <!-- Link static -->
                    <div class="flex flex-col py-3">
                        <div class="h-3 w-20 mb-2 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-5 w-full rounded bg-neutral-secondary-medium"></div>
                    </div>

                    <!-- Created at -->
                    <div class="flex flex-col pt-3">
                        <div class="h-3 w-20 mb-2 rounded bg-neutral-secondary-medium"></div>
                        <div class="h-5 w-36 rounded bg-neutral-secondary-medium"></div>
                    </div>

                </dl>
            @endplaceholder

            <dl class="max-w-md text-heading divide-y divide-default mb-6">
                <div class="flex flex-col pb-3">
                    <dt class="mb-1 text-body text-sm">Name of project</dt>
                    <dd class="text-md font-medium">{{ $project->project_name }}</dd>
                </div>

                <div class="flex flex-col py-3">
                    <dt class="mb-1 text-body text-sm">Slug</dt>
                    <dd class="text-md font-medium">{{ $project->slug }}</dd>
                </div>

                <div class="flex flex-col py-3">
                    <dt class="mb-1 text-body text-sm">Path</dt>
                    <dd class="text-md font-medium">{{ $project->path }}</dd>
                </div>

                <div class="flex flex-col py-3">
                    <dt class="mb-1 text-body text-sm">Preview link</dt>
                    <dd class="text-md font-medium">
                        <a href="{{ route('preview', ['id' => app(IdEncoderService::class)->encode($project->id)]) }}"
                            target="_blank" class="text-brand underline flex">
                            <span class="truncate max-w-[70%]">
                                {{ route('preview', ['id' => app(IdEncoderService::class)->encode($project->id)]) }}
                            </span>
                            <x-lucide-square-arrow-up-right-exit class="w-3 h-3" />
                        </a>
                    </dd>
                </div>

                <div class="flex flex-col py-3">
                    <dt class="mb-1 text-body text-sm">Static link</dt>
                    <dd class="text-md font-medium">
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" readonly value="{{ $staticLink }}"
                                class="block w-full min-w-0 px-3 py-2 text-sm border border-default-medium rounded bg-neutral-secondary-medium text-body">

                            <button type="button" x-data
                                @click="
                                        navigator.clipboard.writeText(@js($staticLink))
                                            .then(() => {
                                                $dispatch('toast', {
                                                    variant: 'success',
                                                    title: 'Success!',
                                                    message: 'Static link copied.'
                                                });
                                            });
                                    "
                                class="shrink-0 px-4 py-2 text-sm font-medium rounded bg-brand text-white cursor-pointer">
                                <span class="inline-flex items-center gap-2">
                                    <x-lucide-clipboard class="w-4 h-4" />
                                </span>
                            </button>
                        </div>

                    </dd>
                </div>


                <div class="flex flex-col pt-3">
                    <dt class="mb-1 text-body text-sm">Created at</dt>
                    <dd class="text-md font-medium">{{ $project->created_at }}</dd>
                </div>
            </dl>
        @endisland
    </x-card>
</div>
